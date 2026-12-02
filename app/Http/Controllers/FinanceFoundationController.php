<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ApprovalRequest;
use App\Models\BillingItem;
use App\Models\BookClosing;
use App\Models\BudgetPlan;
use App\Models\BudgetPlanRevision;
use App\Models\BudgetYear;
use App\Models\BudgetCategory;
use App\Models\Department;
use App\Models\Expense;
use App\Models\ExpenseType;
use App\Models\FundAllocation;
use App\Models\IncomeType;
use App\Models\Invoice;
use App\Models\PaymentSubmission;
use App\Models\SchoolAccount;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\VirtualWallet;
use App\Services\FinanceClosingService;
use App\Services\FinanceLedgerService;
use App\Services\FinanceService;
use App\Services\SchoolContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinanceFoundationController extends Controller
{
    public function accounts(SchoolContext $schoolContext, FinanceLedgerService $ledger): View
    {
        $schoolId = $schoolContext->activeSchoolIdFor();

        return view('pages.keuangan.accounts', [
            'title' => 'Rekening & Wallet Sekolah',
            'accounts' => SchoolAccount::where('school_id', $schoolId)->latest()->get(),
            'eyebrow' => 'Finance Master',
            'description' => 'Daftar rekening kas, bank, dan wallet virtual sebagai sumber saldo ledger.',
            'metrics' => $this->financeMetrics($ledger, $schoolId),
            'rows' => SchoolAccount::where('school_id', $schoolId)->latest()->get(['name', 'type', 'bank_name', 'current_balance', 'is_active']),
            'columns' => ['name' => 'Nama', 'type' => 'Tipe', 'bank_name' => 'Bank', 'current_balance' => 'Saldo', 'is_active' => 'Aktif'],
            'form' => [
                'action' => route('finance.accounts.store'),
                'fields' => [
                    ['name' => 'name', 'label' => 'Nama Rekening', 'placeholder' => 'Kas Bendahara'],
                    ['name' => 'type', 'label' => 'Tipe', 'placeholder' => 'Tunai / Bank / Wallet'],
                    ['name' => 'bank_name', 'label' => 'Bank', 'placeholder' => 'BRI'],
                ],
                'button' => 'Tambah Rekening',
            ],
        ]);
    }

    public function storeAccount(Request $request, SchoolContext $schoolContext, FinanceService $finance): RedirectResponse
    {
        $schoolId = $this->activeSchoolId($request, $schoolContext);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(['Tunai', 'Bank'])],
            'bank_name' => ['exclude_unless:type,Bank', 'required', 'string', 'max:80'],
            'account_number' => ['exclude_unless:type,Bank', 'required', 'string', 'max:100'],
            'opening_balance' => ['required', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'source_funding' => ['nullable', Rule::in(['komite', 'bos', 'lainnya'])],
        ]);

        $finance->createAccount($schoolId, $validated);

        return redirect()->route('finance.accounts')
            ->with('success', 'Rekening Sekolah disimpan')
            ->with('success_modal', 'Rekening Sekolah disimpan');
    }

    public function updateAccount(Request $request, SchoolAccount $account, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        if ((int) $account->school_id !== (int) $schoolId) {
            abort(403, 'Aksi tidak diizinkan untuk sekolah ini.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(['Tunai', 'Bank'])],
            'bank_name' => ['exclude_unless:type,Bank', 'required', 'string', 'max:80'],
            'account_number' => ['exclude_unless:type,Bank', 'required', 'string', 'max:100'],
            'is_active' => ['nullable'],
            'source_funding' => ['nullable', Rule::in(['komite', 'bos', 'lainnya'])],
        ]);

        $account->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'source_funding' => array_key_exists('source_funding', $validated) ? $validated['source_funding'] : $account->source_funding,
            'bank_name' => $validated['type'] === 'Bank' ? ($validated['bank_name'] ?? null) : null,
            'account_number' => $validated['type'] === 'Bank' ? ($validated['account_number'] ?? null) : null,
            'is_active' => filter_var($request->input('is_active', true), FILTER_VALIDATE_BOOLEAN),
        ]);

        return redirect()->route('finance.accounts')->with('success', 'Rekening Sekolah berhasil diperbarui.');
    }

    public function transferAccount(Request $request, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $this->activeSchoolId($request, $schoolContext);

        $validated = $request->validate([
            'from_account_id' => [
                'required',
                'integer',
                Rule::exists('school_accounts', 'id')->where(fn ($query) => $query->where('school_id', $schoolId)->where('is_active', true)),
            ],
            'to_account_id' => [
                'required',
                'integer',
                'different:from_account_id',
                Rule::exists('school_accounts', 'id')->where(fn ($query) => $query->where('school_id', $schoolId)->where('is_active', true)),
            ],
            'amount' => ['required', 'numeric', 'min:1'],
            'transfer_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'from_account_id.required' => 'Rekening asal wajib dipilih.',
            'from_account_id.exists' => 'Rekening asal tidak valid atau nonaktif.',
            'to_account_id.required' => 'Rekening tujuan wajib dipilih.',
            'to_account_id.different' => 'Rekening tujuan tidak boleh sama dengan rekening asal.',
            'to_account_id.exists' => 'Rekening tujuan tidak valid atau nonaktif.',
            'amount.required' => 'Nominal transfer wajib diisi.',
            'amount.min' => 'Nominal transfer minimal Rp 1.',
            'transfer_date.required' => 'Tanggal transfer wajib diisi.',
        ]);

        $amount = (float) $validated['amount'];

        DB::transaction(function () use ($schoolId, $validated, $amount) {
            \App\Models\FinanceAccountTransfer::create([...$validated, 'school_id' => $schoolId, 'created_by' => auth()->id()]);
            $fromAccount = SchoolAccount::where('school_id', $schoolId)->lockForUpdate()->findOrFail($validated['from_account_id']);
            $toAccount = SchoolAccount::where('school_id', $schoolId)->lockForUpdate()->findOrFail($validated['to_account_id']);

            if ((float) $fromAccount->current_balance < $amount) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => 'Saldo rekening asal tidak mencukupi (Saldo saat ini: Rp '.number_format($fromAccount->current_balance, 0, ',', '.').').',
                ]);
            }

            $fromAccount->decrement('current_balance', $amount);
            $toAccount->increment('current_balance', $amount);
        });

        return redirect()->route('finance.accounts')
            ->with('success', 'Transfer antar rekening sebesar Rp '.number_format($amount, 0, ',', '.').' berhasil diproses.');
    }

    public function virtualWallets(SchoolContext $schoolContext): View
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $wallets = VirtualWallet::where('school_id', $schoolId)
            ->latest()
            ->get();

        $totalNominal = $wallets->sum('nominal');
        $activeCount = $wallets->filter(fn ($w) => in_array(strtolower($w->status), ['active', 'aktif']))->count();

        $metrics = [
            ['label' => 'Total Dompet Virtual', 'value' => (string) $wallets->count()],
            ['label' => 'Total Saldo / Nominal', 'value' => 'Rp '.number_format($totalNominal, 0, ',', '.')],
            ['label' => 'Dompet Aktif', 'value' => (string) $activeCount],
        ];

        return view('pages.keuangan.virtual-wallets', [
            'title' => 'Dompet Virtual',
            'wallets' => $wallets,
            'metrics' => $metrics,
        ]);
    }

    public function storeVirtualWallet(Request $request, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $this->activeSchoolId($request, $schoolContext);
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('virtual_wallets')->where(fn ($query) => $query->where('school_id', $schoolId)),
            ],
            'nominal' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'status' => ['required', 'string', Rule::in(['active', 'inactive', 'Aktif', 'Nonaktif'])],
            'source' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama dompet virtual wajib diisi.',
            'name.unique' => 'Dompet virtual dengan nama "'.$request->input('name').'" sudah ada.',
            'nominal.required' => 'Nominal wajib diisi.',
            'nominal.numeric' => 'Nominal harus berupa angka yang valid.',
            'status.required' => 'Status dompet wajib dipilih.',
        ]);

        $status = in_array(strtolower($validated['status']), ['active', 'aktif']) ? 'active' : 'inactive';

        VirtualWallet::create([
            'school_id' => $schoolId,
            'name' => $validated['name'],
            'nominal' => $validated['nominal'],
            'status' => $status,
            'source' => $validated['source'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('finance.virtual-wallets')
            ->with('success', 'Dompet virtual "'.$validated['name'].'" berhasil disimpan.');
    }

    public function updateVirtualWallet(Request $request, VirtualWallet $virtualWallet, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        if ((int) $virtualWallet->school_id !== (int) $schoolId) {
            abort(403, 'Aksi tidak diizinkan untuk sekolah ini.');
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('virtual_wallets')->where(fn ($query) => $query->where('school_id', $schoolId))->ignore($virtualWallet->id),
            ],
            'nominal' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'status' => ['required', 'string', Rule::in(['active', 'inactive', 'Aktif', 'Nonaktif'])],
            'source' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama dompet virtual wajib diisi.',
            'name.unique' => 'Dompet virtual dengan nama "'.$request->input('name').'" sudah ada.',
            'nominal.required' => 'Nominal wajib diisi.',
            'nominal.numeric' => 'Nominal harus berupa angka yang valid.',
            'status.required' => 'Status dompet wajib dipilih.',
        ]);

        $status = in_array(strtolower($validated['status']), ['active', 'aktif']) ? 'active' : 'inactive';

        $virtualWallet->update([
            'name' => $validated['name'],
            'nominal' => $validated['nominal'],
            'status' => $status,
            ...array_intersect_key($validated, ['source' => true]),
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('finance.virtual-wallets')
            ->with('success', 'Dompet virtual "'.$virtualWallet->name.'" berhasil diperbarui.');
    }

    public function destroyVirtualWallet(VirtualWallet $virtualWallet, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        if ((int) $virtualWallet->school_id !== (int) $schoolId) {
            abort(403, 'Aksi tidak diizinkan untuk sekolah ini.');
        }

        $name = $virtualWallet->name;
        $virtualWallet->delete();

        return redirect()->route('finance.virtual-wallets')
            ->with('success', 'Dompet virtual "'.$name.'" berhasil dihapus.');
    }

    public function incomeTypes(SchoolContext $schoolContext): View
    {
        $schoolId = $schoolContext->activeSchoolIdFor();

        $incomeTypes = IncomeType::with(['fundAllocations.account', 'fundAllocations.virtualWallet'])
            ->where('school_id', $schoolId)
            ->latest()
            ->get();

        $count = IncomeType::where('school_id', $schoolId)->count();
        $codeNumber = $count + 1;
        do {
            $nextCode = 'JP'.str_pad((string) $codeNumber, 4, '0', STR_PAD_LEFT);
            $codeNumber++;
        } while (IncomeType::where('school_id', $schoolId)->where('code', $nextCode)->exists());

        $categories = ['Komite', 'BOS', 'Hibah', 'Lainnya'];
        $accounts = SchoolAccount::where('school_id', $schoolId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'bank_name', 'account_number']);

        $virtualWallets = VirtualWallet::where('school_id', $schoolId)
            ->whereIn('status', ['active', 'Aktif'])
            ->orderBy('name')
            ->get(['id', 'name', 'nominal', 'source']);

        return view('pages.keuangan.income-types', [
            'title' => 'Jenis Pemasukan',
            'incomeTypes' => $incomeTypes,
            'nextCode' => $nextCode,
            'categories' => $categories,
            'accounts' => $accounts,
            'virtualWallets' => $virtualWallets,
        ]);
    }

    public function expenseTypes(SchoolContext $schoolContext): View
    {
        $schoolId = $schoolContext->activeSchoolIdFor();

        $expenseTypes = ExpenseType::where('school_id', $schoolId)
            ->latest()
            ->get();

        $nextCode = $this->nextExpenseTypeCode($schoolId, 'Komite');
        $nextBosCode = $this->nextExpenseTypeCode($schoolId, 'BOS Reguler');

        $totalCount = $expenseTypes->count();
        $komiteCount = $expenseTypes->filter(fn ($e) => strtolower($e->source_funding ?? '') === 'komite')->count();
        $bosCount = $expenseTypes->filter(fn ($e) => str_contains(strtolower($e->source_funding ?? ''), 'bos') || in_array($e->source_funding, ['BOP', 'DAK']))->count();
        $approvalCount = $expenseTypes->filter(fn ($e) => (bool) $e->requires_approval)->count();

        $metrics = [
            ['label' => 'Total Jenis Pengeluaran', 'value' => (string) $totalCount],
            ['label' => 'Pengeluaran Komite', 'value' => (string) $komiteCount],
            ['label' => 'Pengeluaran BOS', 'value' => (string) $bosCount],
            ['label' => 'Perlu Approval', 'value' => (string) $approvalCount],
        ];

        $sourceFundings = ['Komite', 'BOS Reguler', 'BOS Afirmasi', 'BOS Kinerja'];
        $bosComponentsBySource = BudgetCategory::where('school_id', $schoolId)
            ->where('is_active', true)
            ->whereIn('source_funding', array_slice($sourceFundings, 1))
            ->orderBy('name')
            ->get()
            ->groupBy('source_funding')
            ->map(fn ($components) => $components->pluck('name')->unique()->values()->all())
            ->all();
        foreach (array_slice($sourceFundings, 1) as $source) {
            $bosComponentsBySource[$source] ??= [];
        }

        return view('pages.keuangan.expense-types', [
            'title' => 'Jenis Pengeluaran',
            'expenseTypes' => $expenseTypes,
            'nextCode' => $nextCode,
            'nextBosCode' => $nextBosCode,
            'metrics' => $metrics,
            'sourceFundings' => $sourceFundings,
            'bosComponentsBySource' => $bosComponentsBySource,
        ]);
    }

    public function storeIncomeType(Request $request, SchoolContext $schoolContext, FinanceService $finance): RedirectResponse
    {
        $schoolId = $this->activeSchoolId($request, $schoolContext);
        $usesAllocation = filter_var($request->input('uses_allocation', false), FILTER_VALIDATE_BOOLEAN);

        $rules = [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('income_types')->where(fn ($query) => $query->where('school_id', $schoolId)),
            ],
            'code' => ['nullable', 'string', 'max:40'],
            'category' => ['required', 'string', 'max:50'],
            'uses_allocation' => ['nullable'],
            'requires_approval' => ['nullable'],
        ];

        if ($usesAllocation) {
            $rules['allocations'] = ['nullable', 'array'];
            $rules['allocations.*.name'] = ['nullable', 'string', 'max:120'];
            $rules['allocations.*.method'] = ['nullable', 'string', Rule::in(['persentase', 'nominal'])];
            $rules['allocations.*.amount'] = ['nullable', 'numeric', 'min:0'];
            $rules['allocations.*.virtual_wallet_id'] = ['nullable'];
            $rules['allocations.*.account_id'] = ['nullable'];
        }

        $validated = $request->validate($rules, [
            'name.required' => 'Nama jenis pemasukan wajib diisi.',
            'name.unique' => 'Jenis pemasukan dengan nama "'.$request->input('name').'" sudah ada.',
            'category.required' => 'Kategori wajib dipilih.',
        ]);

        if (empty($validated['code'])) {
            $count = IncomeType::where('school_id', $schoolId)->count();
            $codeNumber = $count + 1;
            do {
                $code = 'JP'.str_pad((string) $codeNumber, 4, '0', STR_PAD_LEFT);
                $codeNumber++;
            } while (IncomeType::where('school_id', $schoolId)->where('code', $code)->exists());
            $validated['code'] = $code;
        }

        $validated['uses_allocation'] = $usesAllocation;
        $validated['requires_approval'] = filter_var($request->input('requires_approval', false), FILTER_VALIDATE_BOOLEAN);

        $incomeType = $finance->createIncomeType($schoolId, $validated);

        if ($usesAllocation && ! empty($request->input('allocations'))) {
            foreach ($request->input('allocations') as $alloc) {
                $walletId = $alloc['virtual_wallet_id'] ?? $alloc['account_id'] ?? null;
                if (! empty($alloc['name']) && ! empty($walletId)) {
                    $isVirtual = VirtualWallet::where('school_id', $schoolId)->where('id', $walletId)->exists();
                    $isAccount = (! $isVirtual) && SchoolAccount::where('school_id', $schoolId)->where('id', $walletId)->exists();

                    FundAllocation::create([
                        'school_id' => $schoolId,
                        'income_type_id' => $incomeType->id,
                        'virtual_wallet_id' => $isVirtual ? (int) $walletId : null,
                        'account_id' => $isAccount ? (int) $walletId : null,
                        'name' => $alloc['name'],
                        'method' => $alloc['method'] ?? 'persentase',
                        'amount' => $alloc['amount'] ?? 0,
                        'status' => 'active',
                    ]);

                    if ($isVirtual) {
                        $vw = VirtualWallet::where('school_id', $schoolId)->find($walletId);
                        if ($vw && (empty($vw->source) || $vw->source === '-')) {
                            $vw->update(['source' => $incomeType->name]);
                        }
                    }
                }
            }
        }

        return redirect()->route('finance.income-types')
            ->with('success_modal', true)
            ->with('success', 'Data jenis pemasukan berhasil disimpan ke dalam sistem.');
    }

    public function updateIncomeType(Request $request, IncomeType $incomeType, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        if ((int) $incomeType->school_id !== (int) $schoolId) {
            abort(403, 'Aksi tidak diizinkan untuk sekolah ini.');
        }

        $usesAllocation = filter_var($request->input('uses_allocation', false), FILTER_VALIDATE_BOOLEAN);

        $rules = [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('income_types')->where(fn ($query) => $query->where('school_id', $schoolId))->ignore($incomeType->id),
            ],
            'category' => ['required', 'string', 'max:50'],
            'uses_allocation' => ['nullable'],
            'requires_approval' => ['nullable'],
        ];

        if ($usesAllocation) {
            $rules['allocations'] = ['nullable', 'array'];
            $rules['allocations.*.name'] = ['nullable', 'string', 'max:120'];
            $rules['allocations.*.method'] = ['nullable', 'string', Rule::in(['persentase', 'nominal'])];
            $rules['allocations.*.amount'] = ['nullable', 'numeric', 'min:0'];
            $rules['allocations.*.virtual_wallet_id'] = ['nullable'];
            $rules['allocations.*.account_id'] = ['nullable'];
        }

        $validated = $request->validate($rules, [
            'name.required' => 'Nama jenis pemasukan wajib diisi.',
            'name.unique' => 'Jenis pemasukan dengan nama "'.$request->input('name').'" sudah ada.',
            'category.required' => 'Kategori wajib dipilih.',
        ]);

        $usesAllocation = filter_var($request->input('uses_allocation', false), FILTER_VALIDATE_BOOLEAN);
        $incomeType->update([
            'name' => $validated['name'],
            'category' => $validated['category'],
            'uses_allocation' => $usesAllocation,
            'requires_approval' => filter_var($request->input('requires_approval', false), FILTER_VALIDATE_BOOLEAN),
        ]);

        if ($usesAllocation) {
            $incomeType->fundAllocations()->delete();
            if (! empty($request->input('allocations'))) {
                foreach ($request->input('allocations') as $alloc) {
                    $walletId = $alloc['virtual_wallet_id'] ?? $alloc['account_id'] ?? null;
                    if (! empty($alloc['name']) && ! empty($walletId)) {
                        $isVirtual = VirtualWallet::where('school_id', $schoolId)->where('id', $walletId)->exists();
                        $isAccount = (! $isVirtual) && SchoolAccount::where('school_id', $schoolId)->where('id', $walletId)->exists();

                        FundAllocation::create([
                            'school_id' => $schoolId,
                            'income_type_id' => $incomeType->id,
                            'virtual_wallet_id' => $isVirtual ? (int) $walletId : null,
                            'account_id' => $isAccount ? (int) $walletId : null,
                            'name' => $alloc['name'],
                            'method' => $alloc['method'] ?? 'persentase',
                            'amount' => $alloc['amount'] ?? 0,
                            'status' => 'active',
                        ]);

                        if ($isVirtual) {
                            $vw = VirtualWallet::where('school_id', $schoolId)->find($walletId);
                            if ($vw && (empty($vw->source) || $vw->source === '-')) {
                                $vw->update(['source' => $incomeType->name]);
                            }
                        }
                    }
                }
            }
        } else {
            $incomeType->fundAllocations()->delete();
        }

        return redirect()->route('finance.income-types')
            ->with('success', 'Data jenis pemasukan berhasil diperbarui.');
    }

    public function setIncomeTypeStatus(Request $request, IncomeType $incomeType, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        if ((int) $incomeType->school_id !== (int) $schoolId) {
            abort(403, 'Aksi tidak diizinkan untuk sekolah ini.');
        }

        $validated = $request->validate(['is_active' => ['required', 'boolean']]);
        $incomeType->update(['is_active' => (bool) $validated['is_active']]);

        return redirect()->route('finance.income-types')->with('success', $incomeType->is_active
            ? 'Jenis pemasukan berhasil diaktifkan.'
            : 'Jenis pemasukan berhasil dinonaktifkan.');
    }

    public function storeExpenseType(Request $request, SchoolContext $schoolContext, FinanceService $finance): RedirectResponse
    {
        $schoolId = $this->activeSchoolId($request, $schoolContext);
        $sourceFundings = ['Komite', 'BOS Reguler', 'BOS Afirmasi', 'BOS Kinerja'];
        $isBos = str_starts_with((string) $request->input('source_funding'), 'BOS ');
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'source_funding' => ['required', Rule::in($sourceFundings)],
            'bos_component' => [Rule::requiredIf($isBos), 'nullable', 'string', 'max:100', Rule::exists('budget_categories', 'name')->where(fn ($query) => $query
                ->where('school_id', $schoolId)
                ->where('source_funding', $request->input('source_funding'))
                ->where('is_active', true))],
            'requires_approval' => ['nullable', 'boolean'],
            'supporting_document' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'name.required' => 'Kolom nama pengeluaran wajib diisi.',
            'source_funding.required' => 'Sumber dana harus dipilih.',
        ]);

        $validated['code'] = $this->nextExpenseTypeCode($schoolId, $validated['source_funding']);
        $validated['bos_component'] = $isBos ? $validated['bos_component'] : null;

        if ($request->hasFile('supporting_document')) {
            $validated['supporting_document_path'] = $request->file('supporting_document')->store('expense-types-docs', 'public');
        }

        $finance->createExpenseType($schoolId, $validated);

        return back()->with('success', 'Jenis pengeluaran disimpan');
    }

    public function updateExpenseType(Request $request, ExpenseType $expenseType, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $this->activeSchoolId($request, $schoolContext);
        abort_unless((int) $expenseType->school_id === $schoolId, 404);

        $sourceFundings = ['Komite', 'BOS Reguler', 'BOS Afirmasi', 'BOS Kinerja'];
        $isBos = str_starts_with((string) $request->input('source_funding'), 'BOS ');
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:40'],
            'source_funding' => ['required', Rule::in($sourceFundings)],
            'bos_component' => [Rule::requiredIf($isBos), 'nullable', 'string', 'max:100', Rule::exists('budget_categories', 'name')->where(fn ($query) => $query
                ->where('school_id', $schoolId)
                ->where('source_funding', $request->input('source_funding'))
                ->where('is_active', true))],
            'requires_approval' => ['nullable', 'boolean'],
            'supporting_document' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'name.required' => 'Kolom nama pengeluaran wajib diisi.',
            'source_funding.required' => 'Sumber dana harus dipilih.',
        ]);

        if ($request->hasFile('supporting_document')) {
            $validated['supporting_document_path'] = $request->file('supporting_document')->store('expense-types-docs', 'public');
        }

        $validated['requires_approval'] = (bool) ($request->input('requires_approval', false));
        $validated['bos_component'] = $isBos ? $validated['bos_component'] : null;

        $expenseType->update($validated);

        return back()->with('success', 'Jenis pengeluaran disimpan');
    }

    public function setExpenseTypeStatus(Request $request, ExpenseType $expenseType, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        abort_unless((int) $expenseType->school_id === (int) $schoolId, 403);

        $validated = $request->validate(['is_active' => ['required', 'boolean']]);
        $expenseType->update(['is_active' => (bool) $validated['is_active']]);

        return back()->with('success', $expenseType->is_active
            ? 'Jenis pengeluaran berhasil diaktifkan.'
            : 'Jenis pengeluaran berhasil dinonaktifkan.');
    }

    public function allocations(SchoolContext $schoolContext): View
    {
        $schoolId = $schoolContext->activeSchoolIdFor();

        return view('pages.foundation.index', [
            'title' => 'Alokasi Dana',
            'eyebrow' => 'Finance Master',
            'description' => 'Aturan alokasi sumber pemasukan ke rekening sekolah.',
            'rows' => FundAllocation::query()
                ->with(['incomeType:id,name', 'account:id,name'])
                ->where('school_id', $schoolId)
                ->latest()
                ->get(),
            'columns' => ['name' => 'Nama', 'incomeType.name' => 'Jenis Pemasukan', 'account.name' => 'Rekening', 'method' => 'Metode', 'amount' => 'Nominal', 'status' => 'Status'],
        ]);
    }

    public function storeAllocation(Request $request, SchoolContext $schoolContext, FinanceService $finance): RedirectResponse
    {
        $schoolId = $this->activeSchoolId($request, $schoolContext);
        $validated = $request->validate([
            'income_type_id' => ['required', 'integer', Rule::exists('income_types', 'id')->where(fn ($query) => $query->where('school_id', $schoolId)->where('is_active', true))],
            'account_id' => ['required', 'integer', Rule::exists('school_accounts', 'id')->where(fn ($query) => $query->where('school_id', $schoolId))],
            'name' => ['required', 'string', 'max:120'],
            'method' => ['nullable', 'string', 'max:40'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        $finance->createFundAllocation($schoolId, $validated);

        return back()->with('success', 'Alokasi dana berhasil ditambahkan.');
    }

    public function budgetYears(SchoolContext $schoolContext): View
    {
        $schoolId = $schoolContext->activeSchoolIdFor();

        return view('pages.keuangan.budget-years', [
            'budgetYears' => BudgetYear::where('school_id', $schoolId)->latest('start_date')->get(),
        ]);
    }

    public function storeBudgetYear(Request $request, SchoolContext $schoolContext, FinanceService $finance): RedirectResponse
    {
        $schoolId = $this->activeSchoolId($request, $schoolContext);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $finance->createBudgetYear($schoolId, $validated);

        return back()->with('success', 'Tahun anggaran disimpan');
    }

    public function updateBudgetYear(Request $request, BudgetYear $budgetYear, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $this->activeSchoolId($request, $schoolContext);
        abort_unless((int) $budgetYear->school_id === $schoolId, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'string', Rule::in(['active', 'closed'])],
        ]);

        if ($validated['status'] !== $budgetYear->status) {
            throw \Illuminate\Validation\ValidationException::withMessages(['status' => 'Status tahun anggaran mengikuti Tutup Buku Tahunan dan pembukaan kembali oleh pengguna berwenang.']);
        }
        if ($budgetYear->status === 'closed') {
            throw \Illuminate\Validation\ValidationException::withMessages(['budget_year_id' => 'Buka kembali tahun anggaran sebelum mengubah data.']);
        }
        $budgetYear->update($validated);

        return back()->with('success', 'Tahun anggaran berhasil diperbarui.');
    }

    public function destroyBudgetYear(BudgetYear $budgetYear, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        abort_unless((int) $budgetYear->school_id === (int) $schoolId, 403);

        if ($budgetYear->status === 'closed') {
            return back()->with('error', 'Tahun anggaran tidak dapat dihapus karena sudah tutup buku.');
        }

        $hasPlans = BudgetPlan::where('school_id', $schoolId)->where('budget_year_id', $budgetYear->id)->exists();
        if ($hasPlans) {
            return back()->with('error', 'Tahun anggaran tidak dapat dihapus karena sudah ada perencanaan atau transaksi anggaran.');
        }

        $budgetYear->delete();

        return back()->with('success', 'Tahun anggaran berhasil dihapus.');
    }

    public function budgets(Request $request, SchoolContext $schoolContext): View
    {
        $schoolId = $schoolContext->activeSchoolIdFor();

        $budgetYears = BudgetYear::where('school_id', $schoolId)->orderByDesc('start_date')->get();
        $selectedYearId = $request->query('budget_year_id');
        $selectedSource = $request->query('source_funding');

        $query = BudgetPlan::with(['budgetYear', 'revisions'])
            ->where('school_id', $schoolId);

        if ($selectedYearId) {
            $query->where('budget_year_id', $selectedYearId);
        }
        if ($selectedSource && $selectedSource !== 'Semua') {
            $query->where('source_funding', 'like', "%{$selectedSource}%");
        }

        $budgetPlans = $query->latest()->get();
        $allPlans = BudgetPlan::where('school_id', $schoolId)->get();

        $metrics = [
            ['label' => 'Tahun Anggaran', 'value' => $budgetYears->count()],
            ['label' => 'Total Rencana', 'value' => $allPlans->count()],
            ['label' => 'Pending Approval', 'value' => $allPlans->where('status', 'pending')->count()],
            ['label' => 'Total Anggaran', 'value' => 'Rp '.number_format($allPlans->sum('amount'), 0, ',', '.')],
        ];

        $bosSources = app(\App\Services\BosIncomeService::class)->sources((int) $schoolId)->all();
        $bosComponents = \App\Models\BudgetCategory::where('school_id', $schoolId)->where('is_active', true)->pluck('name')->unique()->values()->all();
        if ($bosComponents === []) { $bosComponents = ['Pembelajaran', 'Belanja pegawai', 'Belanja barang', 'Belanja modal', 'Pemeliharaan']; }

        return view('pages.keuangan.budgets', [
            'budgetYears' => $budgetYears,
            'budgetPlans' => $budgetPlans,
            'metrics' => $metrics,
            'bosSources' => $bosSources,
            'bosComponents' => $bosComponents,
            'selectedYearId' => $selectedYearId,
            'selectedSource' => $selectedSource ?? 'Semua',
        ]);
    }

    public function budgetRevisions(Request $request, SchoolContext $schoolContext): View
    {
        $schoolId = $schoolContext->activeSchoolIdFor();

        $budgetYears = BudgetYear::where('school_id', $schoolId)->orderByDesc('start_date')->get();
        $activeBudgetYear = $budgetYears->firstWhere('status', 'active') ?? $budgetYears->first();
        $selectedYearId = $request->query('budget_year_id', $activeBudgetYear?->id);

        $budgetPlansQuery = BudgetPlan::with([
            'budgetYear',
            'revisions' => fn ($q) => $q->latest(),
            'revisions.requestedBy',
            'revisions.reviewedBy',
        ])
            ->where('school_id', $schoolId);

        if ($selectedYearId) {
            $budgetPlansQuery->where('budget_year_id', $selectedYearId);
        }

        $budgetPlans = $budgetPlansQuery->orderBy('program_name')->orderBy('activity_name')->get();

        $allRevisions = BudgetPlanRevision::with(['budgetPlan.budgetYear', 'requestedBy', 'reviewedBy'])
            ->where('school_id', $schoolId)
            ->latest()
            ->get();

        $metrics = [
            ['label' => 'Total Rencana Anggaran', 'value' => $budgetPlans->count()],
            ['label' => 'Total Usulan Revisi', 'value' => $allRevisions->count()],
            ['label' => 'Revisi Pending', 'value' => $allRevisions->where('status', 'pending')->count()],
            ['label' => 'Revisi Disetujui', 'value' => $allRevisions->where('status', 'approved')->count()],
        ];

        return view('pages.keuangan.budget-revisions', [
            'budgetYears' => $budgetYears,
            'selectedYearId' => $selectedYearId ? (int) $selectedYearId : null,
            'activeBudgetYear' => $activeBudgetYear,
            'budgetPlans' => $budgetPlans,
            'revisions' => $allRevisions,
            'metrics' => $metrics,
        ]);
    }

    public function updateBudget(Request $request, BudgetPlan $budgetPlan, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $this->activeSchoolId($request, $schoolContext);
        abort_unless((int) $budgetPlan->school_id === $schoolId, 404);
        if ($budgetPlan->status === 'approved') {
            throw \Illuminate\Validation\ValidationException::withMessages(['amount' => 'Anggaran yang disetujui harus diubah melalui Revisi Anggaran dan persetujuan kepala sekolah.']);
        }
        if ($budgetPlan->budgetYear?->status !== 'active') {
            throw \Illuminate\Validation\ValidationException::withMessages(['budget_year_id' => 'Tahun anggaran sudah ditutup.']);
        }

        $validated = $request->validate([
            'budget_year_id' => ['required', 'integer', Rule::exists('budget_years', 'id')->where(fn ($query) => $query->where('school_id', $schoolId)->where('status', 'active'))],
            'source_funding' => ['required', 'string', 'max:50'],
            'program_name' => ['required', 'string', 'max:160'],
            'activity_name' => ['required', 'string', 'max:160'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        $budgetPlan->update($validated);

        return back()->with('success', 'Rencana anggaran berhasil diperbarui.');
    }

    public function storeBudget(Request $request, SchoolContext $schoolContext, FinanceService $finance): RedirectResponse
    {
        $schoolId = $this->activeSchoolId($request, $schoolContext);

        $budgetCategoryId = null;
        if ($request->filled('bos_component') && strcasecmp($request->input('source_funding', ''), 'Komite') !== 0) {
            $component = \App\Models\BudgetCategory::where('school_id', $schoolId)->where('source_funding', $request->input('source_funding'))
                ->where('name', $request->input('bos_component'))->where('is_active', true)->first();
            if (! $component) {
                throw \Illuminate\Validation\ValidationException::withMessages(['bos_component' => 'Tambahkan pasangan sumber dana dan komponen di master BOS sebelum menyusun anggaran.']);
            }
            $budgetCategoryId = $component->id;
        }

        if ($request->has('programs') && is_array($request->input('programs'))) {
            $validated = $request->validate([
                'budget_year_id' => ['required', 'integer', Rule::exists('budget_years', 'id')->where(fn ($query) => $query->where('school_id', $schoolId)->where('status', 'active'))],
                'source_funding' => ['required', 'string', 'max:100'],
                'programs' => ['required', 'array', 'min:1'],
                'programs.*.name' => ['required', 'string', 'max:160'],
                'programs.*.activities' => ['required', 'array', 'min:1'],
                'programs.*.activities.*.name' => ['required', 'string', 'max:160'],
                'programs.*.activities.*.amount' => ['required', 'numeric', 'min:0'],
            ], [
                'programs.*.name.required' => 'Nama program tidak boleh kosong.',
                'programs.*.activities.min' => 'Minimal 1 kegiatan dalam setiap program.',
                'programs.*.activities.*.name.required' => 'Nama kegiatan wajib diisi.',
                'programs.*.activities.*.amount.required' => 'Nominal kegiatan harus diisi.',
            ]);

            $sourceFunding = $validated['source_funding'];

            DB::transaction(function () use ($validated, $finance, $schoolId, $request, $sourceFunding, $budgetCategoryId) {
            foreach ($validated['programs'] as $prog) {
                $progName = $prog['name'];
                foreach ($prog['activities'] as $act) {
                    $finance->createBudgetPlan($schoolId, $request->user()->id, [
                        'budget_year_id' => $validated['budget_year_id'],
                        'budget_category_id' => $budgetCategoryId,
                        'source_funding' => $sourceFunding,
                        'program_name' => $progName,
                        'activity_name' => $act['name'],
                        'amount' => $act['amount'],
                    ]);
                }
            }

            });

            return back()
                ->with('success_modal', true)
                ->with('success', 'Susunan anggaran disimpan');
        }

        $validated = $request->validate([
            'budget_year_id' => ['required', 'integer', Rule::exists('budget_years', 'id')->where(fn ($query) => $query->where('school_id', $schoolId)->where('status', 'active'))],
            'source_funding' => ['required', 'string', 'max:100'],
            'program_name' => ['required', 'string', 'max:160'],
            'activity_name' => ['required', 'string', 'max:160'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        $finance->createBudgetPlan($schoolId, $request->user()->id, [...$validated, 'budget_category_id' => $budgetCategoryId]);

        return back()
            ->with('success_modal', true)
            ->with('success', 'Susunan anggaran disimpan');
    }

    public function destroyBudget(BudgetPlan $budgetPlan, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        abort_unless((int) $budgetPlan->school_id === (int) $schoolId, 403);

        $hasExpenses = Expense::where('school_id', $schoolId)
            ->where(function ($q) use ($budgetPlan) {
                $q->where('budget_plan_id', $budgetPlan->id)->orWhere('expense_name', 'like', "%{$budgetPlan->activity_name}%")
                    ->orWhere('expense_name', 'like', "%{$budgetPlan->program_name}%");
            })->exists();

        if ($hasExpenses) {
            return back()->with('error', 'Susunan anggaran tidak dapat dihapus karena sudah ada transaksi realisasi belanja.');
        }

        $budgetPlan->revisions()->delete();
        $budgetPlan->delete();

        return back()->with('success', 'Susunan anggaran berhasil dihapus.');
    }

    public function storeBudgetRevision(Request $request, BudgetPlan $budgetPlan, SchoolContext $schoolContext, FinanceService $finance): RedirectResponse
    {
        $schoolId = $this->activeSchoolId($request, $schoolContext);
        abort_unless((int) $budgetPlan->school_id === $schoolId, 404);

        $validated = $request->validate([
            'new_amount' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:300'],
        ], [
            'new_amount.required' => 'Nominal baru wajib diisi.',
            'new_amount.min' => 'Nominal baru tidak boleh negatif.',
            'reason.required' => 'Alasan revisi wajib diisi.',
            'reason.max' => 'Alasan revisi maksimal 300 karakter.',
        ]);

        $finance->reviseBudgetPlan($schoolId, $request->user()->id, $budgetPlan->id, $validated);

        return back()
            ->with('success', 'Revisi anggaran disimpan')
            ->with('success_modal', true)
            ->with('success_subtitle', 'Data revisi anggaran berhasil disimpan dan dikirim ke Kepala Sekolah untuk persetujuan.');
    }

    public function approvals(SchoolContext $schoolContext): View
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $roles = app(\App\Services\PermissionService::class)->rolesForActiveSchool(auth()->user());
        $paymentsOnly = request('type') === 'payment' || (in_array('teller', $roles, true) && ! array_intersect($roles, ['bendahara', 'kepsek', 'super_admin']));
        $approvals = ApprovalRequest::with(['requester', 'reviewer', 'approvable'])
            ->where('school_id', $schoolId)
            ->when($paymentsOnly, fn ($query) => $query->where('type', 'payment')->where('approvable_type', PaymentSubmission::class))
            ->latest()
            ->get();

        $metrics = [
            ['label' => 'Total Pengajuan', 'value' => $approvals->count()],
            ['label' => 'Pending Approval', 'value' => $approvals->where('status', 'pending')->count()],
            ['label' => 'Disetujui', 'value' => $approvals->where('status', 'approved')->count()],
            ['label' => 'Ditolak', 'value' => $approvals->where('status', 'rejected')->count()],
        ];

        return view('pages.keuangan.approvals', [
            'title' => $paymentsOnly ? 'Approval Tunggakan' : 'Antrian Approval Keuangan',
            'approvals' => $approvals,
            'metrics' => $metrics,
            'paymentsOnly' => $paymentsOnly,
        ]);
    }

    public function billing(SchoolContext $schoolContext): View
    {
        $schoolId = $schoolContext->activeSchoolIdFor();

        $incomeTypes = IncomeType::where('school_id', $schoolId)->active()->orderBy('name')->get();
        $academicYears = AcademicYear::where(function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId)->orWhereNull('school_id');
        })->orderBy('year', 'desc')->get();
        $departments = Department::where(function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId)->orWhereNull('school_id');
        })->orderBy('name')->get();
        $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();
        $students = Student::where('school_id', $schoolId)->with('schoolClasses')->orderBy('name')->get();

        // Calculate student arrears for Tunggakan Siswa tab and refresh late fees before status classification
        $invoices = Invoice::with(['student.schoolClasses', 'transactions', 'invoiceItems'])
            ->ownedBySchool($schoolId)
            ->get();

        foreach ($invoices as $invoice) {
            app(\App\Services\BillingPaymentService::class)->refreshCharges($invoice, now());
        }

        $billingItems = BillingItem::with(['incomeType', 'academicYear', 'department', 'schoolClass', 'student', 'periods', 'invoices.transactions'])
            ->where('school_id', $schoolId)
            ->latest()
            ->get();

        $arrearsStudents = $students->map(function ($student) use ($invoices) {
            $studentInvoices = $invoices->where('student_id', $student->id);
            $totalRemaining = $studentInvoices->sum(fn ($inv) => $inv->remaining_amount);
            $unpaidInvoices = $studentInvoices->filter(fn ($inv) => $inv->remaining_amount > 0)->values();

            $status = 'lunas';
            if ($totalRemaining > 0) {
                $hasOverdue = $unpaidInvoices->contains(fn ($inv) => $inv->due_date && \Carbon\Carbon::parse($inv->due_date)->endOfDay()->isPast());
                $hasPaidSome = $unpaidInvoices->contains(fn ($inv) => $inv->paid_amount > 0 || str_contains(strtolower($inv->status ?? ''), 'cicil'));
                if ($hasOverdue) {
                    $status = 'menunggak';
                } elseif ($hasPaidSome) {
                    $status = 'cicil';
                } else {
                    $status = 'belum bayar';
                }
            }

            $allInvoicesData = $studentInvoices->map(function ($inv) {
                $rem = (float) $inv->remaining_amount;
                $paid = (float) $inv->paid_amount;
                $isOverdue = $inv->due_date && \Carbon\Carbon::parse($inv->due_date)->endOfDay()->isPast();

                if ($rem <= 0 || strtolower($inv->status) === 'lunas') {
                    $invStatus = 'Lunas';
                } elseif ($isOverdue && $rem > 0) {
                    $invStatus = 'Menunggak';
                } elseif ($paid > 0 || str_contains(strtolower($inv->status ?? ''), 'cicil')) {
                    $invStatus = 'Cicil';
                } else {
                    $invStatus = 'Belum Bayar';
                }

                return [
                    'id' => $inv->id,
                    'invoice_number' => $inv->invoice_number,
                    'item_name' => $inv->invoiceItems->first()?->name ?? 'SPP Komite',
                    'period' => $inv->due_date ? $inv->due_date->translatedFormat('F Y') : 'Juli 2025',
                    'total_amount' => (float) $inv->total_amount,
                    'paid_amount' => $paid,
                    'remaining_amount' => $rem,
                    'principal_amount' => (float) ($inv->principal_amount ?? $inv->total_amount),
                    'late_fee_amount' => (float) $inv->late_fee_amount,
                    'status' => $invStatus,
                    'due_date' => $inv->due_date ? $inv->due_date->format('d M Y') : '-',
                    'due_date_raw' => $inv->due_date ? $inv->due_date->format('Y-m-d') : '',
                ];
            })->values();

            $transactionsData = $studentInvoices->flatMap(function ($inv) {
                return $inv->transactions->map(function ($tx) use ($inv) {
                    return [
                        'id' => $tx->id,
                        'receipt_number' => $tx->receipt_number,
                        'date' => $tx->payment_date ? \Carbon\Carbon::parse($tx->payment_date)->translatedFormat('d M Y') : '-',
                        'item_name' => $inv->invoiceItems->first()?->name ?? 'SPP Komite',
                        'amount_paid' => (float) $tx->amount_paid,
                        'method' => $tx->payment_method ?? 'Tunai',
                        'recipient' => $tx->recipient_name ?? 'Bendahara',
                    ];
                });
            })->sortByDesc('date')->values();

            return [
                'id' => $student->id,
                'name' => $student->name,
                'nis' => $student->nis ?? '-',
                'nisn' => $student->nisn ?? '-',
                'class_name' => $student->schoolClasses->first()?->name ?? 'Kelas X',
                'total_arrears' => (float) $totalRemaining,
                'status' => $status,
                'unpaid_count' => $unpaidInvoices->count(),
                'invoices' => $allInvoicesData,
                'unpaid_invoices' => $allInvoicesData->where('remaining_amount', '>', 0)->values(),
                'payments' => $transactionsData,
            ];
        })->filter(fn ($s) => $s['total_arrears'] > 0 || $s['invoices']->isNotEmpty())->values();

        $komiteIncomeTypes = $incomeTypes->filter(fn ($it) => strtolower($it->category ?? '') === 'komite');
        $billingDetails = $billingItems->flatMap(function ($item) use ($invoices) {
            $periods = $item->periods->sortByDesc('start_date');

            return ($periods->isNotEmpty() ? $periods : collect([null]))->map(function ($period) use ($item, $invoices) {
                $matched = $invoices->filter(fn ($inv) => $period
                    ? (int) $inv->billing_period_id === (int) $period->id
                    : ($inv->billing_item_id ? (int) $inv->billing_item_id === (int) $item->id : $inv->invoiceItems->contains(fn ($ii) => $ii->name === $item->name)));
                $rows = $matched->map(fn ($inv) => [
                    'id' => $inv->id, 'nis' => $inv->student?->nis ?? '-', 'name' => $inv->student?->name ?? '-',
                    'class_name' => $inv->student?->schoolClasses->firstWhere('academic_year_id', $item->academic_year_id)?->name ?? '-',
                    'amount' => (float) $inv->total_amount, 'principal_amount' => (float) ($inv->principal_amount ?? $inv->total_amount),
                    'late_fee_amount' => (float) $inv->late_fee_amount, 'remaining_amount' => (float) $inv->remaining_amount,
                    'status' => $inv->remaining_amount <= 0 ? 'Paid' : 'Unpaid',
                    'payment_date' => $inv->transactions->whereIn('status', ['approved', 'confirmed'])->sortByDesc('payment_date')->first()?->payment_date?->format('d M Y') ?? '-',
                ])->values();
                $due = $period?->due_date ?? $item->due_date;

                return [
                    'id' => $period ? 'period-'.$period->id : 'bill-'.$item->id, 'billing_item_id' => $item->id,
                    'name' => $item->name, 'income_type_name' => $item->incomeType?->name ?? '-',
                    'academic_year_name' => $item->academicYear?->year ?? '-', 'amount' => (float) $item->amount,
                    'billing_frequency' => $item->billing_frequency, 'period_label' => $period?->period_key === 'once' ? 'Sekali' : ($period?->start_date?->locale('id')->translatedFormat('F Y') ?? 'Belum terbit'),
                    'period_date' => $period?->start_date?->toDateString() ?? '',
                    'start_date' => ($period?->start_date ?? $item->start_date)?->format('d M Y') ?? '-',
                    'due_date' => $due?->format('d M Y') ?? '-',
                    'status' => $period ? ($due->endOfDay()->isPast() ? 'deactive' : 'active') : ($item->status === 'active' ? 'active' : 'deactive'),
                    'configuration_status' => $item->status,
                    'update_url' => route('finance.billing.update', $item), 'delete_url' => route('finance.billing.destroy', $item),
                    'status_raw' => $item->status, 'students' => $rows, 'total_students' => $rows->count(),
                    'paid_count' => $rows->where('status', 'Paid')->count(), 'unpaid_count' => $rows->where('status', 'Unpaid')->count(),
                ];
            });
        })->values();
        $targetStudents = $students->filter(fn ($student) => $student->is_active && $student->status === 'active')->values();

        $schoolAccounts = SchoolAccount::where('school_id', $schoolId)->where('is_active', true)->get();

        $metrics = [
            ['label' => 'Total Item Tagihan', 'value' => $billingItems->count()],
            ['label' => 'Total Nominal', 'value' => 'Rp '.number_format($billingItems->sum('amount'), 0, ',', '.')],
            ['label' => 'Total Murid Menunggak', 'value' => $arrearsStudents->where('total_arrears', '>', 0)->count().' murid'],
            ['label' => 'Transfer Pending', 'value' => PaymentSubmission::where('school_id', $schoolId)->where('status', 'pending')->count()],
        ];

        return view('pages.keuangan.billing', [
            'billingItems' => $billingItems,
            'billingDetails' => $billingDetails,
            'incomeTypes' => $incomeTypes,
            'komiteIncomeTypes' => $komiteIncomeTypes,
            'academicYears' => $academicYears,
            'departments' => $departments,
            'classes' => $classes,
            'students' => $students,
            'arrearsStudents' => $arrearsStudents,
            'schoolAccounts' => $schoolAccounts,
            'metrics' => $metrics,
            'targetStudents' => $targetStudents,
            'generations' => $targetStudents->pluck('generation')->filter()->unique()->sortDesc()->values(),
            'isSmk' => strtolower($schoolContext->activeSchool()?->level ?? '') === 'smk',
            'whatsappConfigured' => app(\App\Contracts\BillingWhatsAppGateway::class)->configured(),
        ]);
    }

    public function storeBilling(\App\Http\Requests\StoreCommitteeBillingRequest $request, SchoolContext $schoolContext, \App\Services\BillingService $billing): RedirectResponse
    {
        $schoolId = $this->activeSchoolId($request, $schoolContext);
        $attributes = $request->validated();
        $type = IncomeType::where('school_id', $schoolId)->active()->findOrFail($attributes['income_type_id']);
        $year = AcademicYear::findOrFail($attributes['academic_year_id']);
        $attributes['name'] = $attributes['name'] ?? $type->name.' '.$year->year;
        $bill = $billing->create($schoolId, $attributes);
        $count = $billing->targetStudents($bill)->count();

        return back()->with('success', 'Tagihan berhasil disimpan.')
            ->with('success_modal', true)->with('success_title', 'Tagihan berhasil dibuat')
            ->with('success_message', $bill->periods()->exists() ? 'Tagihan diterbitkan untuk '.$count.' siswa dan disimpan ke dalam sistem.' : 'Konfigurasi tersimpan untuk '.$count.' siswa. Invoice akan diterbitkan pada tanggal mulai penagihan.')
            ->with('target_student_count', $count);
    }

    public function updateBilling(\App\Http\Requests\UpdateCommitteeBillingRequest $request, BillingItem $billingItem, SchoolContext $schoolContext, \App\Services\BillingService $billing): RedirectResponse
    {
        $request->merge(['_billing_action' => 'edit', 'billing_item_id' => $billingItem->id]);
        $schoolId = $this->activeSchoolId($request, $schoolContext);
        abort_unless((int) $billingItem->school_id === $schoolId, 404);

        $validated = $request->validated();

        if ($billingItem->periods()->exists() && isset($validated['billing_frequency']) && $validated['billing_frequency'] !== $billingItem->billing_frequency) {
            throw \Illuminate\Validation\ValidationException::withMessages(['billing_frequency' => 'Periode tagihan yang sudah terbit tidak dapat diubah. Buat konfigurasi baru.']);
        }
        if (($validated['target_type'] ?? 'school') === 'school') {
            foreach (['target_student_id', 'target_class_id', 'target_department_id', 'target_generation'] as $key) {
                $validated[$key] = null;
            }
        }
        $candidate = $billingItem->replicate();
        $candidate->fill($validated);
        if (! $billing->targetStudents($candidate)->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['target_type' => 'Tidak ada siswa aktif yang sesuai dengan pilihan target.']);
        }
        $billingItem->update($validated);

        return back()->with('success', 'Tagihan berhasil diperbarui.');
    }

    public function destroyBilling(BillingItem $billingItem, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        abort_unless((int) $billingItem->school_id === $schoolId, 404);

        if ($billingItem->periods()->exists()) {
            return back()->with('error', 'Tagihan yang sudah diterbitkan tidak dapat dihapus. Nonaktifkan konfigurasi untuk menghentikan penerbitan berikutnya.');
        }
        $hasPaidInvoices = Invoice::where('school_id', $schoolId)
            ->whereHas('invoiceItems', fn ($q) => $q->where('name', $billingItem->name))
            ->where(function ($q) {
                $q->where('status', 'Lunas')
                    ->orWhereHas('transactions');
            })
            ->exists();

        if ($hasPaidInvoices) {
            return back()->with('error', 'Tagihan tidak dapat dihapus jika sudah ada transaksi pembayaran. Hanya dapat dinonaktifkan.');
        }

        $billingItem->delete();

        return back()->with('success', 'Tagihan berhasil dihapus.');
    }

    public function storeIncome(Request $request, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $this->activeSchoolId($request, $schoolContext);
        $category = strtolower($request->input('category', 'komite'));

        if ($category === 'bos') {
            return app(BosIncomeController::class)->store($request, $schoolContext, app(\App\Services\BosIncomeService::class));
        }

        if ($category === 'hibah') {
            return app(GrantIncomeController::class)->store($request, $schoolContext, app(\App\Services\GrantIncomeService::class));
        }

        if ($category === 'lainnya') {
            return app(OtherIncomeController::class)->store($request, $schoolContext, app(\App\Services\OtherIncomeService::class));
        }

        return back()->with('error', 'Kategori pemasukan tidak valid.');
    }

    public function closing(Request $request, SchoolContext $schoolContext, FinanceClosingService $closingService): View
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $tab = strtolower((string) $request->query('tab', $request->query('type', 'komite')));
        if (! in_array($tab, ['komite', 'bos', 'all'])) {
            $tab = 'komite';
        }
        if ($tab === 'komite') {
            return app(CommitteeClosingController::class)->index($request, $schoolContext, app(\App\Services\CommitteeClosingService::class));
        }
        if ($tab === 'bos') {
            return app(BosClosingController::class)->index($request, $schoolContext, app(\App\Services\BosClosingService::class), app(\App\Services\BosIncomeService::class));
        }

        $closingTypeForValidation = $tab === 'bos' ? 'bos' : 'monthly';
        $validation = $closingService->validate($schoolId, $closingTypeForValidation);

        $closingsQuery = BookClosing::with('closedBy')
            ->where('school_id', $schoolId)
            ->latest('closed_at');

        if ($tab === 'komite') {
            $closingsQuery->whereIn('type', ['monthly', 'yearly']);
        } elseif ($tab === 'bos') {
            $closingsQuery->where('type', 'bos');
        }

        $closings = $closingsQuery->get();
        $accounts = SchoolAccount::where('school_id', $schoolId)
            ->orderBy('id')
            ->get();

        $lastClosing = $closings->first();

        $metrics = [
            ['label' => 'Total Periode Ditutup', 'value' => $closings->count().' periode'],
            ['label' => 'Tutup Buku Terakhir', 'value' => $lastClosing ? $lastClosing->period : 'Belum Ada'],
            ['label' => 'Status Audit Kesiapan', 'value' => $validation['all_passed'] ? 'Siap Tutup Buku' : 'Perlu Tindakan'],
            ['label' => 'Approval Pending', 'value' => $validation['pending_approvals'].' item'],
        ];

        return view('pages.keuangan.closing', [
            'title' => 'Tutup Buku & Penguncian Periode',
            'eyebrow' => 'Financial Closing',
            'description' => 'Tutup buku bulanan, tahunan, dan BOS merekam snapshot saldo kas/bank dan membekukan transaksi.',
            'closings' => $closings,
            'validation' => $validation,
            'accounts' => $accounts,
            'metrics' => $metrics,
            'budgetYears' => BudgetYear::where('school_id', $schoolId)->where('status', 'active')->get(),
            'bosSources' => app(\App\Services\BosIncomeService::class)->sources((int) $schoolId),
            'activeTab' => $tab,
        ]);
    }

    public function storeClosing(Request $request, SchoolContext $schoolContext, FinanceClosingService $closing): RedirectResponse
    {
        if (in_array($request->input('type'), ['monthly', 'yearly'], true)) {
            return app(CommitteeClosingController::class)->store($request, $schoolContext, app(\App\Services\CommitteeClosingService::class));
        }
        if ($request->input('type') === 'bos') {
            return app(BosClosingController::class)->store($request, $schoolContext, app(\App\Services\BosClosingService::class));
        }
        $schoolId = $this->activeSchoolId($request, $schoolContext);
        $validated = $request->validate([
            'type' => ['required', 'in:monthly,yearly,bos'],
            'period' => ['required', 'string', 'max:25'],
            'bos_type' => ['nullable', 'string', 'max:50'],
        ]);

        $period = $validated['period'];
        if ($validated['type'] === 'bos' && ! empty($validated['bos_type'])) {
            $period = $validated['bos_type'].' '.$period;
        }

        $closing->close($schoolId, $validated['type'], $period, $request->user()->id);

        return back()->with('success', 'Periode finance berhasil ditutup dan saldo telah dikunci.');
    }

    public function reopenClosing(Request $request, BookClosing $closing, SchoolContext $schoolContext, FinanceClosingService $service): RedirectResponse
    {
        abort_unless((int) $closing->school_id === $schoolContext->activeSchoolIdFor(), 403);
        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        $service->reopen($closing, $request->user(), $validated['reason']);

        return back()->with('success', 'Periode dibuka kembali. Alasan dan pengguna dicatat dalam audit.');
    }

    public function ledger(Request $request, SchoolContext $schoolContext, FinanceLedgerService $ledger): View
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $entries = $ledger->entries($schoolId, [
            'from' => $request->input('from'),
            'to' => $request->input('to'),
            'source_funding' => $request->input('source_funding'),
            'account_id' => $request->input('account_id'),
        ]);

        return view('pages.foundation.index', [
            'title' => 'Ledger Finance',
            'eyebrow' => 'Finance Ledger',
            'description' => 'Penerimaan dan pengeluaran yang sudah disetujui pada sekolah aktif.',
            'ledger' => $entries,
            'rows' => $entries,
            'columns' => ['date' => 'Tanggal', 'ref' => 'Referensi', 'description' => 'Keterangan', 'debet' => 'Debet', 'kredit' => 'Kredit'],
        ]);
    }

    public function reports(Request $request, SchoolContext $schoolContext, FinanceLedgerService $ledger): View
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $tab = strtolower((string) $request->query('tab', ''));
        if (! in_array($tab, ['komite', 'bos', 'all'])) {
            $sourceQuery = $request->query('source_funding');
            if ($sourceQuery && strcasecmp($sourceQuery, 'komite') === 0) {
                $tab = 'komite';
            } elseif ($sourceQuery && strcasecmp($sourceQuery, 'bos') === 0) {
                $tab = 'bos';
            } else {
                $tab = 'all';
            }
        }

        $sourceFunding = match ($tab) {
            'komite' => 'Komite',
            'bos' => 'BOS',
            default => $request->query('source_funding'),
        };

        $filters = array_filter([
            'from' => $request->input('from'),
            'to' => $request->input('to'),
            'source_funding' => $sourceFunding,
            'account_id' => $request->input('account_id'),
        ]);

        $summary = $ledger->summary($schoolId);
        $entries = $ledger->entries($schoolId, $filters);
        $accounts = SchoolAccount::where('school_id', $schoolId)->get();

        $debetTotal = (float) $entries->sum('debet');
        $kreditTotal = (float) $entries->sum('kredit');
        $surplusDefisit = $debetTotal - $kreditTotal;

        $komiteExpenseBreakdown = collect();
        $bosComponentBreakdown = collect();
        $bosBudgetRealization = collect();
        $bosTaxBreakdown = collect();

        if ($tab === 'komite') {
            $komiteAccounts = $accounts->filter(fn ($a) => strtolower($a->source_funding ?? '') === 'komite' || in_array(strtolower($a->type), ['cash', 'tunai']));
            $metrics = [
                ['label' => 'Penerimaan Komite (SPP)', 'value' => 'Rp '.number_format($debetTotal, 0, ',', '.')],
                ['label' => 'Pengeluaran Komite', 'value' => 'Rp '.number_format($kreditTotal, 0, ',', '.')],
                ['label' => 'Surplus / (Defisit) Komite', 'value' => 'Rp '.number_format($surplusDefisit, 0, ',', '.')],
                ['label' => 'Sisa Piutang / Tunggakan Siswa', 'value' => 'Rp '.number_format($summary['outstanding'], 0, ',', '.')],
                ['label' => 'Saldo Kas & Bank Komite', 'value' => 'Rp '.number_format($komiteAccounts->sum('current_balance'), 0, ',', '.')],
            ];

            $komiteExpenseBreakdown = Expense::where('school_id', $schoolId)
                ->where('status', 'approved')
                ->where(fn ($query) => $query
                    ->whereRaw('LOWER(source_funding) = ?', ['komite'])
                    ->orWhereHas('expenseType', fn ($type) => $type->whereRaw('LOWER(source_funding) = ?', ['komite'])))
                ->with('expenseType')
                ->get()
                ->groupBy(fn ($e) => $e->expenseType?->name ?? 'Operasional Umum')
                ->map(fn ($group, $name) => [
                    'name' => $name,
                    'count' => $group->count(),
                    'total' => (float) $group->sum('amount'),
                ])->values();
        } elseif ($tab === 'bos') {
            $bosAccounts = $accounts->filter(fn ($a) => strtolower($a->source_funding ?? '') === 'bos' || strtolower($a->type) === 'bos');
            $bosExpenses = Expense::where('school_id', $schoolId)->where('status', 'approved')
                ->where(fn ($q) => $q->where('source_funding', 'like', 'BOS%')->orWhereIn('source_funding', ['BOP', 'DAK']))->get();
            $bosTaxes = (float) $bosExpenses->sum('tax_amount');
            $metrics = [
                ['label' => 'Penerimaan BOS (SP2D)', 'value' => 'Rp '.number_format($debetTotal, 0, ',', '.')],
                ['label' => 'Realisasi Belanja BOS', 'value' => 'Rp '.number_format($kreditTotal, 0, ',', '.')],
                ['label' => 'Surplus / (Defisit) BOS', 'value' => 'Rp '.number_format($surplusDefisit, 0, ',', '.')],
                ['label' => 'Pajak Belanja BOS', 'value' => 'Rp '.number_format($bosTaxes, 0, ',', '.')],
                ['label' => 'Saldo Kas & Bank BOS', 'value' => 'Rp '.number_format($bosAccounts->sum('current_balance'), 0, ',', '.')],
            ];

            $bosComponentBreakdown = Expense::where('school_id', $schoolId)
                ->where('status', 'approved')
                ->where(fn ($q) => $q->where('source_funding', 'like', 'BOS%')
                    ->orWhereIn('source_funding', ['BOP', 'DAK'])
                    ->orWhereHas('budgetCategory', fn ($bc) => $bc->where('source_funding', 'like', 'BOS%')->orWhereIn('source_funding', ['BOP', 'DAK'])))
                ->with('budgetCategory')
                ->get()
                ->groupBy(fn ($e) => $e->budgetCategory?->name ?? 'Belanja Barang & Jasa')
                ->map(fn ($group, $name) => [
                    'component' => $name,
                    'count' => $group->count(),
                    'total' => (float) $group->sum('amount'),
                    'tax' => (float) $group->sum('tax_amount'),
                ])->values();

            $bosPlans = BudgetPlan::where('school_id', $schoolId)->where('status', 'approved')
                ->where(fn ($q) => $q->whereRaw('LOWER(source_funding) LIKE ?', ['bos%'])->orWhereRaw('LOWER(source_funding) LIKE ?', ['bop%'])->orWhereRaw('LOWER(source_funding) LIKE ?', ['dak%']))
                ->with('budgetCategory')
                ->get();

            $bosBudgetRealization = $bosPlans->map(function ($plan) use ($schoolId) {
                $spent = (float) Expense::where('school_id', $schoolId)->where('budget_plan_id', $plan->id)->where('status', 'approved')->sum('amount');
                $pagu = (float) $plan->amount;
                $rem = max(0, $pagu - $spent);
                $pct = $pagu > 0 ? round(($spent / $pagu) * 100, 1) : 0;
                return [
                    'name' => trim($plan->program_name.' / '.$plan->activity_name, ' /'),
                    'component' => $plan->budgetCategory?->name ?? 'Komponen BOS',
                    'source' => $plan->source_funding,
                    'pagu' => $pagu,
                    'spent' => $spent,
                    'remaining' => $rem,
                    'percentage' => $pct,
                ];
            });

            $bosTaxBreakdown = $bosExpenses->where('tax_amount', '>', 0)->groupBy(fn ($e) => $e->tax_type ?: 'Pajak Lainnya')
                ->map(fn ($group, $type) => [
                    'type' => $type,
                    'count' => $group->count(),
                    'total' => (float) $group->sum('tax_amount'),
                    'paid' => (float) $group->where('is_tax_paid', true)->sum('tax_amount'),
                    'unpaid' => (float) $group->where('is_tax_paid', false)->sum('tax_amount'),
                ])->values();
        } else {
            $metrics = [
                ['label' => 'Total Penerimaan', 'value' => 'Rp '.number_format($debetTotal, 0, ',', '.')],
                ['label' => 'Total Pengeluaran', 'value' => 'Rp '.number_format($kreditTotal, 0, ',', '.')],
                ['label' => 'Surplus / (Defisit)', 'value' => 'Rp '.number_format($surplusDefisit, 0, ',', '.')],
                ['label' => 'Sisa Piutang Siswa', 'value' => 'Rp '.number_format($summary['outstanding'], 0, ',', '.')],
                ['label' => 'Total Saldo Rekening', 'value' => 'Rp '.number_format($summary['total_balance'] ?? $summary['account_balance'], 0, ',', '.')],
            ];
        }

        return view('pages.keuangan.reports', [
            'title' => 'Laporan Keuangan & Pembukuan',
            'eyebrow' => 'Finance Reports',
            'description' => 'Ringkasan mutasi kas, realisasi anggaran, dan buku jurnal keuangan sekolah yang telah disetujui.',
            'summary' => $summary,
            'entries' => $entries,
            'accounts' => $accounts,
            'filters' => $filters,
            'metrics' => $metrics,
            'activeTab' => $tab,
            'komiteExpenseBreakdown' => $komiteExpenseBreakdown,
            'bosComponentBreakdown' => $bosComponentBreakdown,
            'bosBudgetRealization' => $bosBudgetRealization,
            'bosTaxBreakdown' => $bosTaxBreakdown,
        ]);
    }

    private function typePage(string $title, string $type, $rows): View
    {
        return view('pages.foundation.index', [
            'title' => $title,
            'eyebrow' => 'Finance Master',
            'description' => $type === 'income' ? 'Master jenis pemasukan untuk komite, BOS, dan sumber lain.' : 'Master jenis pengeluaran, sumber dana, komponen BOS, dan approval.',
            'rows' => $rows,
            'columns' => $type === 'income'
                ? ['code' => 'Kode', 'name' => 'Nama', 'category' => 'Kategori', 'requires_approval' => 'Approval']
                : ['code' => 'Kode', 'name' => 'Nama', 'source_funding' => 'Sumber', 'requires_approval' => 'Approval'],
        ]);
    }

    private function financeMetrics(FinanceLedgerService $ledger, ?int $schoolId): array
    {
        $summary = $ledger->summary($schoolId);

        return [
            ['label' => 'Terkumpul', 'value' => 'Rp '.number_format($summary['collected'], 0, ',', '.')],
            ['label' => 'Tunggakan', 'value' => 'Rp '.number_format($summary['outstanding'], 0, ',', '.')],
            ['label' => 'Saldo Rekening', 'value' => 'Rp '.number_format($summary['total_balance'] ?? $summary['account_balance'], 0, ',', '.')],
        ];
    }

    private function activeSchoolId(Request $request, SchoolContext $schoolContext): int
    {
        return $schoolContext->activeSchoolIdFor($request->user());
    }

    private function nextExpenseTypeCode(int $schoolId, string $sourceFunding): string
    {
        $prefix = str_starts_with($sourceFunding, 'BOS ') ? 'BOS-' : 'JPK-';
        $latestNumber = ExpenseType::where('school_id', $schoolId)
            ->where('code', 'like', $prefix.'%')
            ->pluck('code')
            ->map(fn ($code) => (int) substr($code, strlen($prefix)))
            ->max() ?? 0;

        return $prefix.str_pad((string) ($latestNumber + 1), 4, '0', STR_PAD_LEFT);
    }
}

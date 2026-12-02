<?php

use App\Models\ApprovalRequest;
use App\Models\Expense;
use App\Models\ExpenseType;
use App\Models\SchoolAccount;
use App\Models\User;
use App\Models\VirtualWallet;
use App\Services\SchoolNotificationFeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function committeeExpenseFixture($test): array
{
    $school = DB::table('schools')->insertGetId(['name' => 'Sekolah Komite', 'level' => 'sma', 'ownership' => 'swasta', 'status' => 'active', 'is_active' => true]);
    $treasurer = User::factory()->create(['role' => 'bendahara']);
    $head = User::factory()->create(['role' => 'kepsek']);
    foreach ([$treasurer, $head] as $user) {
        DB::table('school_user_roles')->insert(['school_id' => $school, 'user_id' => $user->id, 'role' => $user->role, 'is_active' => true, 'membership_status' => 'active']);
    }
    App\Models\AcademicYear::create(['school_id' => $school, 'year' => '2026/2027', 'semester' => 'Ganjil', 'is_active' => true]);
    $type = ExpenseType::create(['school_id' => $school, 'code' => 'KMT-TEST', 'name' => 'Operasional Komite', 'source_funding' => 'komite', 'requires_approval' => true]);
    $cash = SchoolAccount::create(['school_id' => $school, 'name' => 'Kas Sekolah', 'type' => 'Tunai', 'source_funding' => 'komite', 'is_active' => true, 'current_balance' => 1000000]);
    $bank = SchoolAccount::create(['school_id' => $school, 'name' => 'Bank Komite', 'type' => 'Bank', 'source_funding' => 'komite', 'is_active' => true, 'current_balance' => 2000000]);
    $wallet = VirtualWallet::create(['school_id' => $school, 'name' => 'Dompet Operasional', 'source' => 'komite', 'status' => 'active', 'nominal' => 500000]);
    $payload = ['category' => 'Operasional', 'source_funding' => 'Komite', 'expense_type_id' => $type->id, 'virtual_wallet_id' => $wallet->id,
        'expense_name' => 'Konsumsi rapat', 'amount' => 125000, 'transaction_date' => '2026-10-23', 'recipient_name' => 'Katering Sekolah', 'payment_method' => 'Tunai', 'account_id' => $cash->id];
    $test->actingAs($treasurer)->withSession(['active_school_id' => $school]);

    return compact('school', 'treasurer', 'head', 'type', 'cash', 'bank', 'wallet', 'payload');
}

it('creates numbered pending committee expenses and posts both balances only after principal approval', function () {
    extract(committeeExpenseFixture($this));
    $this->get('/bos/belanja')->assertOk()->assertSee('Metode Pembayaran')->assertSee('Kas / Rekening Pembayaran');
    $this->post('/bos/belanja', $payload)->assertSessionHasNoErrors()->assertSessionHas('success');
    $expense = Expense::firstOrFail();
    expect($expense->transaction_number)->toStartWith('EXP20261023')->and($expense->status)->toBe('pending')
        ->and($cash->fresh()->current_balance)->toBe('1000000.00')->and($wallet->fresh()->nominal)->toBe('500000.00');
    $approval = ApprovalRequest::firstOrFail();
    $this->post(route('approvals.approve', $approval))->assertForbidden();
    $this->actingAs($head);
    expect(app(SchoolNotificationFeed::class)->forUser($head)->pluck('title')->implode(' '))->toContain($expense->transaction_number);
    $this->get('/finance/approvals')->assertOk()->assertSee($expense->transaction_number)->assertSee('Katering Sekolah');
    $this->post(route('approvals.approve', $approval))->assertSessionHasNoErrors();
    expect($cash->fresh()->current_balance)->toBe('875000.00')->and($wallet->fresh()->nominal)->toBe('375000.00')->and($expense->fresh()->posted_at)->not->toBeNull();
    $this->post(route('approvals.approve', $approval))->assertStatus(422);
    expect($cash->fresh()->current_balance)->toBe('875000.00')->and($wallet->fresh()->nominal)->toBe('375000.00');
    expect(app(SchoolNotificationFeed::class)->forUser($head))->toHaveCount(0);
    $duplicate = $approval->replicate();
    $duplicate->fill(['status' => 'pending', 'reviewed_at' => null, 'reviewed_by' => null])->save();
    $this->post(route('approvals.approve', $duplicate))->assertStatus(422);
    expect($cash->fresh()->current_balance)->toBe('875000.00')->and($wallet->fresh()->nominal)->toBe('375000.00');
    $this->actingAs($treasurer)->put('/bos/belanja/'.$expense->id, $payload)->assertStatus(422);
});

it('keeps pending edits unposted and approves the latest validated values', function () {
    extract(committeeExpenseFixture($this));
    $this->post('/bos/belanja', $payload)->assertSessionHasNoErrors();
    $expense = Expense::firstOrFail();
    $this->put('/bos/belanja/'.$expense->id, [...$payload, 'amount' => 150000, 'payment_method' => 'Transfer', 'account_id' => $bank->id])->assertSessionHasNoErrors();
    expect($expense->fresh()->amount)->toBe('150000.00')->and($expense->fresh()->status)->toBe('pending')->and($wallet->fresh()->nominal)->toBe('500000.00');
    $this->actingAs($head)->post(route('approvals.approve', ApprovalRequest::firstOrFail()))->assertSessionHasNoErrors();
    expect($cash->fresh()->current_balance)->toBe('1000000.00')->and($bank->fresh()->current_balance)->toBe('1850000.00')->and($wallet->fresh()->nominal)->toBe('350000.00');
});

it('does not debit a stale committee wallet after a pending expense changes to BOS', function () {
    extract(committeeExpenseFixture($this));
    $this->post('/bos/belanja', $payload)->assertSessionHasNoErrors();
    $expense = Expense::firstOrFail();
    $bank->update(['source_funding' => 'bos']);
    $budgetYear = \App\Models\BudgetYear::create(['school_id' => $school, 'name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 'active']);
    $budget = \App\Models\BudgetPlan::create(['school_id' => $school, 'budget_year_id' => $budgetYear->id, 'source_funding' => 'BOS', 'program_name' => 'Operasional', 'activity_name' => 'Belanja', 'amount' => 500000, 'status' => 'approved']);
    $this->put('/bos/belanja/'.$expense->id, [...$payload, 'source_funding' => 'BOS', 'budget_plan_id' => $budget->id, 'payment_method' => 'Transfer', 'account_id' => $bank->id])->assertSessionHasNoErrors();
    expect($expense->fresh()->virtual_wallet_id)->toBeNull();
    $this->actingAs($head)->post(route('approvals.approve', ApprovalRequest::firstOrFail()))->assertSessionHasNoErrors();
    expect($wallet->fresh()->nominal)->toBe('500000.00')->and($bank->fresh()->current_balance)->toBe('1875000.00');
});

it('posts transfer expenses to their bank and leaves rejection balances unchanged', function () {
    extract(committeeExpenseFixture($this));
    $payload = [...$payload, 'payment_method' => 'Transfer', 'account_id' => $bank->id];
    $this->post('/bos/belanja', $payload)->assertSessionHasNoErrors();
    $this->actingAs($head)->post(route('approvals.reject', ApprovalRequest::firstOrFail()))->assertSessionHasNoErrors();
    expect($bank->fresh()->current_balance)->toBe('2000000.00')->and($wallet->fresh()->nominal)->toBe('500000.00');
    $this->actingAs($treasurer)->post('/bos/belanja', $payload)->assertSessionHasNoErrors();
    $this->actingAs($head)->post(route('approvals.approve', ApprovalRequest::latest('id')->firstOrFail()))->assertSessionHasNoErrors();
    expect($bank->fresh()->current_balance)->toBe('1875000.00')->and($cash->fresh()->current_balance)->toBe('1000000.00')->and($wallet->fresh()->nominal)->toBe('375000.00');
});

it('rolls back the decision and both balances if account or wallet funds were spent while pending', function () {
    extract(committeeExpenseFixture($this));
    $this->post('/bos/belanja', $payload)->assertSessionHasNoErrors();
    $approval = ApprovalRequest::firstOrFail();
    $this->actingAs($head);
    foreach ([$wallet, $cash] as $source) {
        $column = $source instanceof VirtualWallet ? 'nominal' : 'current_balance';
        $balance = $source->$column;
        $source->update([$column => 100]);
        $this->post(route('approvals.approve', $approval))->assertSessionHasErrors('amount');
        expect($approval->fresh()->status)->toBe('pending')->and(Expense::first()->status)->toBe('pending')->and(Expense::first()->posted_at)->toBeNull();
        $source->update([$column => $balance]);
    }
    expect($cash->fresh()->current_balance)->toBe('1000000.00')->and($wallet->fresh()->nominal)->toBe('500000.00');
});

it('validates required fields school scope method and private proof access', function () {
    extract(committeeExpenseFixture($this));
    $this->post('/bos/belanja', ['category' => 'Operasional', 'source_funding' => 'Komite'])->assertSessionHasErrors(['expense_type_id', 'virtual_wallet_id', 'recipient_name', 'amount', 'transaction_date']);
    $this->post('/bos/belanja', [...$payload, 'payment_method' => 'Transfer', 'account_id' => $cash->id])->assertSessionHasErrors('account_id');
    $otherSchool = DB::table('schools')->insertGetId(['name' => 'Sekolah Lain', 'level' => 'sma', 'ownership' => 'swasta', 'status' => 'active', 'is_active' => true]);
    $foreignWallet = VirtualWallet::create(['school_id' => $otherSchool, 'name' => 'Other', 'status' => 'active', 'nominal' => 1000000]);
    $this->post('/bos/belanja', [...$payload, 'virtual_wallet_id' => $foreignWallet->id])->assertSessionHasErrors('virtual_wallet_id');
    Storage::fake('local');
    $this->post('/bos/belanja', [...$payload, 'proof' => UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
    $expense = Expense::firstOrFail();
    expect($expense->proof_path)->toStartWith('finance/expenses/'.$school.'/');
    Storage::disk('local')->assertExists($expense->proof_path);
    $this->get('/bos/belanja/'.$expense->id.'/proof')->assertOk();
    $outsider = User::factory()->create(['role' => 'bendahara']);
    DB::table('school_user_roles')->insert(['school_id' => $otherSchool, 'user_id' => $outsider->id, 'role' => 'bendahara', 'is_active' => true, 'membership_status' => 'active']);
    $this->actingAs($outsider)->withSession(['active_school_id' => $otherSchool])->get('/bos/belanja/'.$expense->id.'/proof')->assertNotFound();
});

it('opens both expense tabs with their own transactions', function () {
    extract(committeeExpenseFixture($this));
    $this->post('/bos/belanja', $payload)->assertSessionHasNoErrors();
    $this->get('/bos/belanja?tab=komite')->assertOk()->assertSee('Konsumsi rapat');
    $this->get('/bos/belanja?tab=bos')->assertOk()->assertViewHas('expenses', fn ($expenses) => $expenses->isEmpty());
});

it('executes a committee expense immediately when its master does not require approval', function () {
    extract(committeeExpenseFixture($this));
    $type->update(['requires_approval' => false]);
    $this->post('/bos/belanja', $payload)->assertSessionHasNoErrors();
    $expense = Expense::firstOrFail();
    expect($expense->status)->toBe('approved')->and($expense->posted_at)->not->toBeNull()
        ->and($cash->fresh()->current_balance)->toBe('875000.00')->and($wallet->fresh()->nominal)->toBe('375000.00');
    expect(ApprovalRequest::count())->toBe(0);
});

function bosApprovedPlanFixture(int $school, int $amount = 500000): \App\Models\BudgetPlan
{
    $budgetYear = \App\Models\BudgetYear::create(['school_id' => $school, 'name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 'active']);
    $category = \App\Models\BudgetCategory::firstOrCreate(
        ['school_id' => $school, 'source_funding' => 'BOS Reguler', 'name' => 'Belanja barang'],
        ['code' => 'REG-01', 'is_active' => true]
    );

    return \App\Models\BudgetPlan::create([
        'school_id' => $school, 'budget_year_id' => $budgetYear->id, 'budget_category_id' => $category->id,
        'source_funding' => 'BOS Reguler', 'program_name' => 'Pembelajaran', 'activity_name' => 'Pengadaan buku',
        'amount' => $amount, 'status' => 'approved',
    ]);
}

it('rejects a non BOS bank for a BOS expense before creating an approval', function () {
    extract(committeeExpenseFixture($this));
    $plan = bosApprovedPlanFixture($school);
    $this->post('/bos/belanja', [...$payload, 'category' => 'BOS', 'source_funding' => 'BOS Reguler', 'budget_plan_id' => $plan->id, 'payment_method' => 'Transfer', 'account_id' => $bank->id])
        ->assertSessionHasErrors('account_id');
    expect(Expense::count())->toBe(0);
});

it('uses only the three supported BOS funding sources for components', function () {
    extract(committeeExpenseFixture($this));
    $this->get('/bos/anggaran')->assertOk()->assertViewHas('sources', ['BOS Reguler', 'BOS Afirmasi', 'BOS Kinerja'])->assertSee('Tambah Komponen BOS');
    $this->post('/bos/anggaran', ['source_funding' => 'Iuran Komite', 'name' => 'Belanja pegawai'])->assertSessionHasErrors('source_funding');
    $this->post('/bos/anggaran', ['source_funding' => 'BOS Reguler', 'name' => 'Belanja pegawai'])->assertSessionHasNoErrors();
});

it('offers and executes a BOS expense type configured for direct posting', function () {
    extract(committeeExpenseFixture($this));
    $plan = bosApprovedPlanFixture($school);
    $type->update(['source_funding' => 'BOS', 'requires_approval' => false]);
    $bank->update(['source_funding' => 'bos']);
    $this->get('/bos/belanja?tab=bos')->assertOk()->assertSee('id="create-bos-expense-type"', false);
    $this->post('/bos/belanja', [...$payload, 'category' => 'BOS', 'source_funding' => 'BOS Reguler', 'budget_plan_id' => $plan->id, 'payment_method' => 'Transfer', 'account_id' => $bank->id])->assertSessionHasNoErrors();
    expect(Expense::firstOrFail()->status)->toBe('approved')->and($bank->fresh()->current_balance)->toBe('1875000.00')
        ->and($wallet->fresh()->nominal)->toBe('500000.00')->and(ApprovalRequest::count())->toBe(0);
});

it('keeps BOS expenses pending when supplied a direct committee expense type', function () {
    extract(committeeExpenseFixture($this));
    $plan = bosApprovedPlanFixture($school);
    $type->update(['requires_approval' => false]);
    $bank->update(['source_funding' => 'bos']);
    $this->post('/bos/belanja', [...$payload, 'category' => 'BOS', 'source_funding' => 'BOS Reguler', 'budget_plan_id' => $plan->id, 'payment_method' => 'Transfer', 'account_id' => $bank->id])->assertSessionHasNoErrors();
    expect(Expense::firstOrFail()->status)->toBe('pending')->and($bank->fresh()->current_balance)->toBe('2000000.00');
});

it('separates active committee and BOS payment account options', function () {
    extract(committeeExpenseFixture($this));
    $other = SchoolAccount::create(['school_id' => $school, 'name' => 'Bank Lainnya', 'type' => 'Bank', 'source_funding' => 'lainnya', 'is_active' => true]);
    $bos = SchoolAccount::create(['school_id' => $school, 'name' => 'Bank BOS', 'type' => 'Bank', 'source_funding' => 'bos', 'is_active' => true]);
    SchoolAccount::create(['school_id' => $school, 'name' => 'Kas BOS', 'type' => 'Tunai', 'source_funding' => 'bos', 'is_active' => true]);
    SchoolAccount::create(['school_id' => $school, 'name' => 'BOS Nonaktif', 'type' => 'Bank', 'source_funding' => 'bos', 'is_active' => false]);
    $this->get('/bos/belanja')->assertOk()
        ->assertViewHas('committeeAccounts', fn ($accounts) => $accounts->pluck('id')->all() === [$cash->id, $bank->id, $other->id])
        ->assertViewHas('bosAccounts', fn ($accounts) => $accounts->pluck('id')->all() === [$bos->id]);
});

it('shows approved budget context and rejects an expense that exceeds the remaining budget', function () {
    extract(committeeExpenseFixture($this));
    $bank->update(['source_funding' => 'bos', 'current_balance' => 2000000]);
    $budgetYear = \App\Models\BudgetYear::create(['school_id' => $school, 'name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 'active']);
    $category = \App\Models\BudgetCategory::create(['school_id' => $school, 'code' => 'REG-01', 'name' => 'Belanja barang', 'source_funding' => 'BOS Reguler', 'is_active' => true]);
    $plan = \App\Models\BudgetPlan::create([
        'school_id' => $school, 'budget_year_id' => $budgetYear->id, 'budget_category_id' => $category->id,
        'source_funding' => 'BOS Reguler', 'program_name' => 'Pembelajaran', 'activity_name' => 'Pengadaan buku',
        'amount' => 500000, 'status' => 'approved',
    ]);

    $this->get('/bos/belanja?tab=bos')->assertOk()
        ->assertViewHas('bosBudgets', fn ($plans) => (float) $plans->firstWhere('id', $plan->id)->budget_amount === 500000.0
            && (float) $plans->firstWhere('id', $plan->id)->realized_amount === 0.0
            && (float) $plans->firstWhere('id', $plan->id)->remaining_amount === 500000.0)
        ->assertSee('Pagu Anggaran')
        ->assertSee('Realisasi')
        ->assertSee('Proyeksi Sisa')
        ->assertSee(route('finance.budgets.revisions'));

    $this->post('/bos/belanja', [
        'category' => 'BOS', 'source_funding' => 'BOS Reguler', 'budget_plan_id' => $plan->id,
        'expense_name' => 'Belanja melebihi pagu', 'amount' => 600000, 'transaction_date' => '2026-10-23',
        'payment_method' => 'Transfer', 'account_id' => $bank->id,
    ])->assertSessionHasErrors('budget_plan_id');
    expect(Expense::count())->toBe(0);
});

it('requires an approved budget plan for every new BOS expense', function () {
    extract(committeeExpenseFixture($this));
    $bank->update(['source_funding' => 'bos']);

    $this->post('/bos/belanja', [
        'category' => 'BOS', 'source_funding' => 'BOS Reguler',
        'expense_name' => 'Belanja tanpa anggaran', 'amount' => 100000, 'transaction_date' => '2026-10-23',
        'payment_method' => 'Transfer', 'account_id' => $bank->id,
    ])->assertSessionHasErrors('budget_plan_id');
    expect(Expense::count())->toBe(0);
});

it('renders komite and bos financial reports without missing expense column errors', function () {
    extract(committeeExpenseFixture($this));
    $type->update(['requires_approval' => false]);
    $this->post('/bos/belanja', $payload)->assertSessionHasNoErrors();

    $plan = bosApprovedPlanFixture($school);
    $bank->update(['source_funding' => 'bos', 'current_balance' => 2000000]);
    $bosType = ExpenseType::create(['school_id' => $school, 'code' => 'BOS-0001', 'name' => 'Belanja Buku BOS', 'source_funding' => 'BOS Reguler', 'requires_approval' => false]);
    $this->post('/bos/belanja', [
        'category' => 'BOS', 'source_funding' => 'BOS Reguler', 'budget_plan_id' => $plan->id,
        'expense_type_id' => $bosType->id, 'expense_name' => 'Beli buku BOS', 'amount' => 150000,
        'transaction_date' => '2026-10-23', 'payment_method' => 'Transfer', 'account_id' => $bank->id,
    ])->assertSessionHasNoErrors();

    $this->get('/finance/reports?tab=komite')->assertOk()->assertSee('Laporan Keuangan Komite')->assertSee('Operasional Komite');
    $this->get('/finance/reports?tab=bos')->assertOk()->assertSee('Laporan Keuangan Dana BOS')->assertSee('Belanja barang')->assertSee('Pembelajaran / Pengadaan buku');
});

it('shows komite budget context and rejects an over-budget komite expense', function () {
    extract(committeeExpenseFixture($this));
    $budgetYear = \App\Models\BudgetYear::create(['school_id' => $school, 'name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 'active']);
    $plan = \App\Models\BudgetPlan::create([
        'school_id' => $school, 'budget_year_id' => $budgetYear->id,
        'source_funding' => 'Komite', 'program_name' => 'Operasional Komite', 'activity_name' => 'Rapat Pleno',
        'amount' => 100000, 'status' => 'approved',
    ]);

    $this->get('/bos/belanja?tab=komite')->assertOk()
        ->assertViewHas('komiteBudgets', fn ($plans) => (float) $plans->firstWhere('id', $plan->id)->remaining_amount === 100000.0);

    $this->post('/bos/belanja', [...$payload, 'budget_plan_id' => $plan->id])
        ->assertSessionHasErrors('budget_plan_id');
    expect(Expense::count())->toBe(0);
});

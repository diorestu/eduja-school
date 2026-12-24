<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\SchoolSubscriptionPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SuperAdminController extends Controller
{
    public function approveSchool(School $school): RedirectResponse
    {
        DB::transaction(function () use ($school): void {
            $school = School::query()->lockForUpdate()->findOrFail($school->id);
            abort_unless($school->status === 'pending', 422, 'Pengajuan sekolah ini sudah diproses.');

            $school->update(['status' => 'active', 'is_active' => true]);

            $school->roles()
                ->where('role', 'pic_sekolah')
                ->where('membership_status', 'pending')
                ->update(['is_active' => true, 'membership_status' => 'active']);

            $school->roles()
                ->where('role', 'pic_sekolah')
                ->where('membership_status', 'active')
                ->each(function ($membership): void {
                    $membership->user()->where('onboarding_status', 'pending')->update(['onboarding_status' => 'active']);
                });
        });

        return redirect()->route('superadmin.dashboard')->with('success', 'Pendaftaran sekolah berhasil disetujui.');
    }

    public function dashboard()
    {
        $pendingSchools = School::query()
            ->where('status', 'pending')
            ->with(['roles' => fn ($query) => $query->where('role', 'pic_sekolah')->with('user:id,name,email')])
            ->orderBy('name')
            ->get();

        $activeSchoolsQuery = School::query()
            ->where('status', 'active')
            ->where('is_active', true);

        $activeSchoolsCount = (clone $activeSchoolsQuery)->count();

        $activeSchoolList = (clone $activeSchoolsQuery)
            ->with(['roles' => fn ($query) => $query
                ->whereIn('role', ['kepsek', 'pic_sekolah'])
                ->where('is_active', true)
                ->where('membership_status', 'active')
                ->with('user:id,name,email')])
            ->withCount([
                'teachers as active_teachers_count' => fn ($query) => $query->where('status', 'active')->where('is_active', true),
                'students as active_students_count' => fn ($query) => $query->where('status', 'active')->where('is_active', true),
            ])
            ->orderBy('name')
            ->limit(10)
            ->get();

        return view('pages.superadmin.dashboard', [
            'title' => 'Dashboard Superadmin',
            'pendingSchools' => $pendingSchools,
            'activeSchools' => $activeSchoolsCount,
            'activeSchoolList' => $activeSchoolList,
        ]);
    }

    public function schools(Request $request)
    {
        $search = trim($request->string('q')->toString());

        $schools = School::query()
            ->where('status', 'active')
            ->where('is_active', true)
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($nested) use ($like): void {
                    $nested->where('name', 'like', $like)
                        ->orWhere('npsn', 'like', $like)
                        ->orWhere('registration_code', 'like', $like)
                        ->orWhere('city', 'like', $like)
                        ->orWhere('province', 'like', $like);
                });
            })
            ->with(['roles' => fn ($query) => $query
                ->whereIn('role', ['kepsek', 'pic_sekolah'])
                ->where('is_active', true)
                ->where('membership_status', 'active')
                ->with('user:id,name,email')])
            ->withCount([
                'teachers as active_teachers_count' => fn ($query) => $query->where('status', 'active')->where('is_active', true),
                'students as active_students_count' => fn ($query) => $query->where('status', 'active')->where('is_active', true),
            ])
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('pages.superadmin.schools', [
            'title' => 'Sekolah Aktif',
            'schools' => $schools,
            'search' => $search,
        ]);
    }

    public function subscriptions()
    {
        return view('pages.superadmin.subscriptions', [
            'title' => 'Pembayaran Langganan',
            'schools' => School::where('status', 'active')->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'payments' => SchoolSubscriptionPayment::with('school:id,name')->latest('billing_period')->latest('id')->paginate(25),
        ]);
    }

    public function storeSubscriptionPayment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'school_id' => ['required', 'integer', 'exists:schools,id'],
            'billing_period' => ['required', 'date_format:Y-m', Rule::unique('school_subscription_payments', 'billing_period')->where('school_id', $request->input('school_id'))],
            'amount' => ['required', 'numeric', 'min:1', 'max:9999999999999.99'],
            'due_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        SchoolSubscriptionPayment::create([
            ...$data,
            'recorded_by' => Auth::id(),
        ]);

        return redirect()->route('superadmin.subscriptions.index')->with('success', 'Tagihan langganan berhasil dicatat.');
    }

    public function markSubscriptionPaid(Request $request, SchoolSubscriptionPayment $payment): RedirectResponse
    {
        $data = $request->validate([
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'payment_method' => ['required', 'string', 'max:50'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        abort_if($payment->paid_at, 422, 'Pembayaran langganan ini sudah tercatat lunas.');
        $payment->update($data);

        return redirect()->route('superadmin.subscriptions.index')->with('success', 'Pembayaran langganan berhasil dicatat lunas.');
    }
}

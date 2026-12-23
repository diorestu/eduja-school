<?php

namespace App\Http\Controllers;

use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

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
}

<?php

use App\Helpers\MenuHelper;
use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows superadmin platform menus without an active school context', function () {
    $superAdmin = User::factory()->create(['role' => 'super_admin']);

    $this->actingAs($superAdmin);
    session()->forget('active_school_id');

    $paths = collect(MenuHelper::getMainNavItems())->pluck('path')->all();

    expect($paths)->toContain('/superadmin', '/superadmin/schools', '/superadmin/subscriptions');
});

it('displays active schools and supporting info on superadmin dashboard and schools page with search', function () {
    $superAdmin = User::factory()->create(['role' => 'super_admin']);
    $kepsek = User::factory()->create(['name' => 'Kepala Test', 'email' => 'kepsek-test@example.test', 'role' => 'kepsek']);

    $school = School::create([
        'name' => 'SMA Nusantara Test',
        'npsn' => '12345678',
        'level' => 'sma',
        'ownership' => 'swasta',
        'city' => 'Makassar',
        'province' => 'Sulawesi Selatan',
        'status' => 'active',
        'is_active' => true,
        'registration_code' => 'EDUJA-TEST01',
    ]);
    $school->roles()->create(['user_id' => $kepsek->id, 'role' => 'kepsek', 'is_active' => true, 'membership_status' => 'active']);
    Teacher::create(['school_id' => $school->id, 'name' => 'Guru Satu', 'role_type' => 'Guru', 'status' => 'active', 'is_active' => true]);
    Student::create(['school_id' => $school->id, 'nis' => 'S001', 'name' => 'Siswa Satu', 'gender' => 'L', 'status' => 'active', 'is_active' => true]);

    School::create([
        'name' => 'SMP Lainnya',
        'npsn' => '87654321',
        'status' => 'active',
        'is_active' => true,
        'registration_code' => 'EDUJA-OTHER2',
    ]);

    $this->actingAs($superAdmin)->get('/superadmin')
        ->assertOk()
        ->assertSee('Daftar sekolah aktif')
        ->assertSee('SMA Nusantara Test')
        ->assertSee('12345678')
        ->assertSee('EDUJA-TEST01')
        ->assertSee('Kepala Test')
        ->assertSee('kepsek-test@example.test')
        ->assertSee('Makassar, Sulawesi Selatan');

    $this->actingAs($superAdmin)->get('/superadmin/schools?q=TEST01')
        ->assertOk()
        ->assertSee('SMA Nusantara Test')
        ->assertDontSee('SMP Lainnya');
});

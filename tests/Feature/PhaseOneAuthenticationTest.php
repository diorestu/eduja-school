<?php

use App\Models\School;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

it('authenticates with a normalized phone number', function () {
    User::factory()->create(['email' => 'phone@example.test', 'phone' => '0812 3456 7890', 'phone_normalized' => '6281234567890', 'password' => Hash::make('password'), 'role' => 'dinas']);

    $this->post('/signin', ['login' => '+62 812-3456-7890', 'password' => 'password'])->assertRedirect('/dinas');
});

it('rejects an account that is not active', function () {
    User::factory()->create(['email' => 'pending@example.test', 'password' => Hash::make('password'), 'onboarding_status' => 'pending', 'role' => 'pic_sekolah']);

    $this->from('/signin')->post('/signin', ['login' => 'pending@example.test', 'password' => 'password'])
        ->assertRedirect('/signin')
        ->assertSessionHasErrors(['email' => 'Akun PIC sekolah Anda masih menunggu persetujuan superadmin.']);
});

it('requires email verification for self-registered guru and lets them verify and login', function () {
    Notification::fake();

    $this->post('/signup', [
        'registration_type' => 'guru',
        'fname' => 'Budi', 'lname' => 'Guru',
        'email' => 'guru-verify@example.test',
        'password' => 'password',
    ])->assertRedirect('/signin')->assertSessionHas('success');

    $user = User::where('email', 'guru-verify@example.test')->firstOrFail();
    expect($user->email_verified_at)->toBeNull();
    Notification::assertSentTo($user, VerifyEmail::class);

    $this->from('/signin')->post('/signin', ['login' => $user->email, 'password' => 'password'])
        ->assertRedirect('/signin')
        ->assertSessionHasErrors('email')
        ->assertSessionHas('unverified_email', $user->email);

    $this->from('/signin')->post(route('verification.resend'), ['email' => $user->email])
        ->assertRedirect('/signin')
        ->assertSessionHas('success');

    $verifyUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())],
    );

    $this->get($verifyUrl)->assertRedirect('/signin')->assertSessionHas('success');
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();

    $this->post('/signin', ['login' => $user->email, 'password' => 'password'])
        ->assertRedirect('/school/select');
});

it('requires school_code when registering as wali murid', function () {
    $this->from('/signup')->post('/signup', [
        'registration_type' => 'wali_murid',
        'fname' => 'Ibu', 'lname' => 'Wali',
        'email' => 'wali-nocode@example.test',
        'password' => 'password',
    ])->assertRedirect('/signup')->assertSessionHasErrors('school_code');
});

it('allows a guru without school to join an active school using a registration code', function () {
    $school = School::create(['name' => 'SMA Negeri Kode', 'status' => 'active', 'is_active' => true, 'registration_code' => 'EDUJA-JOIN01']);
    $user = User::factory()->create(['role' => 'guru', 'email_verified_at' => now()]);

    $this->actingAs($user)->post(route('school.join'), ['school_code' => 'EDUJA-JOIN01'])
        ->assertRedirect('/dashboard')
        ->assertSessionHas('active_school_id', $school->id);
    expect($user->schools()->whereKey($school->id)->exists())->toBeTrue();
});

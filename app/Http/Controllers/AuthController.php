<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\School;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;

class AuthController extends Controller
{
    /**
     * Show the sign-in form.
     */
    public function showSignin()
    {
        return view('pages.auth.signin');
    }

    /**
     * Handle sign-in request.
     */
    public function signin(Request $request)
    {
        $credentials = $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        $login = trim($credentials['login']);
        $user = filter_var($login, FILTER_VALIDATE_EMAIL)
            ? User::where('email', strtolower($login))->first()
            : User::where('phone_normalized', $this->normalizePhone($login))->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors([
                'email' => 'Email/nomor HP atau kata sandi tidak valid.',
            ])->onlyInput('login');
        }

        if ($user->onboarding_status !== 'active') {
            $message = $user->role === 'pic_sekolah' && $user->onboarding_status === 'pending'
                ? 'Akun PIC sekolah Anda masih menunggu persetujuan superadmin.'
                : 'Akun Anda belum aktif. Silakan hubungi admin sekolah atau superadmin.';

            return back()->withErrors([
                'email' => $message,
            ])->onlyInput('login');
        }

        $emailVerificationSatisfied = $user->role !== 'guru'
            || $user->registration_type === 'school_staff'
            || filled($user->email_verified_at);

        if (! $emailVerificationSatisfied) {
            return back()->withErrors([
                'email' => 'Email akun guru Anda belum terverifikasi. Periksa kotak masuk email atau kirim ulang tautan verifikasi.',
            ])->with('unverified_email', $user->email)->onlyInput('login');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return $this->redirectAfterLogin($request, $user);
    }

    private function redirectAfterLogin(Request $request, User $user): RedirectResponse
    {
        $request->session()->forget(['active_school_id', 'url.intended']);
        $route = app(\App\Services\RoleRedirectService::class)->afterLogin($user);
        if ($route === 'dashboard') {
            app(\App\Services\SchoolContext::class)->ensureDefaultSchool($user);
        }

        return redirect()->route($route);
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($digits, '0')) return '62'.substr($digits, 1);
        return $digits;
    }

    /**
     * Show the sign-up form.
     */
    public function showSignup()
    {
        return view('pages.auth.signup');
    }

    /**
     * Handle sign-up request.
     */
    public function signup(Request $request)
    {
        $registrationType = $request->input('registration_type');
        $validated = $request->validate([
            'registration_type' => 'required|in:guru,wali_murid,sekolah',
            'fname' => 'required|string|max:100', 'lname' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email', 'password' => 'required|string|min:6',
            'phone' => 'nullable|string|max:30',
            'school_code' => $registrationType === 'wali_murid' ? 'required|string|max:50' : 'nullable|string|max:50',
            'school_name' => 'required_if:registration_type,sekolah|string|max:150',
        ], [
            'school_code.required' => 'Kode sekolah wajib diisi untuk pendaftaran wali murid.',
        ]);
        $type = $validated['registration_type'];
        $role = ['guru' => 'guru', 'wali_murid' => 'orang_tua', 'sekolah' => 'pic_sekolah'][$type];
        $school = null;
        if (in_array($type, ['guru', 'wali_murid'], true) && ! empty($validated['school_code'])) {
            $school = School::where('registration_code', trim($validated['school_code']))->where('status', 'active')->where('is_active', true)->first();
            if (! $school) return back()->withErrors(['school_code' => 'Kode sekolah tidak valid atau sekolah belum aktif.'])->withInput();
        }
        $user = DB::transaction(function () use ($validated, $type, $role, $school) {
            $user = User::create(['name' => $validated['fname'].' '.$validated['lname'], 'email' => strtolower($validated['email']), 'phone' => $validated['phone'] ?? null, 'phone_normalized' => filled($validated['phone'] ?? null) ? $this->normalizePhone($validated['phone']) : null, 'password' => Hash::make($validated['password']), 'role' => $role, 'registration_type' => $type, 'onboarding_status' => $type === 'sekolah' ? 'pending' : 'active']);
            if ($type === 'sekolah') $school = School::create(['name' => $validated['school_name'], 'status' => 'pending', 'is_active' => false, 'registration_code' => strtoupper('EDUJA-'.substr(bin2hex(random_bytes(4)), 0, 8))]);
            if ($school) $school->roles()->create(['user_id' => $user->id, 'role' => $role, 'is_active' => $type !== 'sekolah', 'membership_status' => $type === 'sekolah' ? 'pending' : 'active']);
            return $user;
        });
        if ($type === 'guru') {
            $user->sendEmailVerificationNotification();
        }
        if ($type === 'wali_murid') {
            Auth::login($user);
            $request->session()->regenerate();

            return $this->redirectAfterLogin($request, $user)->with('success', 'Akun wali murid berhasil didaftarkan!');
        }

        return redirect()->route('login')->with('success', $type === 'sekolah'
            ? 'Pendaftaran sekolah diterima dan sedang menunggu verifikasi superadmin.'
            : 'Akun guru berhasil dibuat. Kami telah mengirim tautan verifikasi ke email Anda—silakan verifikasi sebelum masuk.');
    }

    public function verifyEmail(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);

        if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            return redirect()->route('login')->withErrors([
                'email' => 'Tautan verifikasi email tidak valid.',
            ]);
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        return redirect()->route('login')->with('success', 'Email berhasil diverifikasi. Silakan masuk ke akun EDUJA Anda.');
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', strtolower($validated['email']))->first();

        if ($user && $user->role === 'guru' && $user->registration_type !== 'school_staff' && ! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }

        return back()->with('success', 'Jika email terdaftar sebagai akun guru yang belum terverifikasi, tautan verifikasi baru telah dikirim.');
    }

    public function showForgotPassword()
    {
        return view('pages.auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => 'required|email']);

        Password::sendResetLink(['email' => strtolower(trim($request->input('email')))]);

        return back()->with('status', 'Jika alamat email tersebut terdaftar, tautan pengaturan ulang kata sandi telah dikirim.');
    }

    public function showResetPassword(Request $request, string $token)
    {
        return view('pages.auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $status = Password::reset(
            [
                'email' => strtolower(trim($request->input('email'))),
                'password' => $request->input('password'),
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $request->input('token'),
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.')
            : back()->withErrors(['email' => __($status)])->onlyInput('email');
    }

    /**
     * Handle logout request.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}

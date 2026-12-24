@extends('layouts.fullscreen-layout')

@section('content')
<style>
.auth-page{--auth-paper:#fbf6ed;--auth-ink:#173b3d;--auth-teal:#087f7a;--auth-line:#d8e2da;min-height:100vh;background:var(--auth-paper);color:var(--auth-ink);overflow-x:clip}
.auth-display{font-family:Georgia,'Times New Roman',serif;letter-spacing:-.055em}
.auth-side{background:var(--auth-ink);position:relative;overflow:hidden}
.auth-side:after{content:"";position:absolute;width:320px;height:320px;right:-110px;bottom:-120px;border:1px solid rgba(216,241,231,.22);border-radius:48% 52% 40% 60%;transform:rotate(28deg)}
.auth-input{background:rgba(255,255,255,.55);border:1px solid var(--auth-line);color:var(--auth-ink);transition:border-color 160ms ease,box-shadow 160ms ease,background 160ms ease}
.auth-input:focus{background:#fff;border-color:var(--auth-teal);box-shadow:0 0 0 4px rgba(8,127,122,.12);outline:0}
.auth-button{background:var(--auth-teal);transition:transform 160ms ease,background 160ms ease,box-shadow 160ms ease}
.auth-button:hover{background:#06645f;transform:translateY(-1px);box-shadow:0 10px 20px rgba(8,127,122,.18)}
</style>
<div class="auth-page grid min-h-screen md:grid-cols-[minmax(300px,0.78fr)_minmax(420px,1.22fr)]">
    <aside class="auth-side hidden flex-col justify-between px-7 py-8 text-white sm:px-12 md:flex md:px-14 md:py-12">
        <a href="/" aria-label="Kembali ke beranda"><img src="/images/logo/logo-wide-dark.png" alt="EDUJA — Sekolah Jadi Seru" class="h-10 w-auto object-contain brightness-0 invert"></a>
        <div class="relative z-10 max-w-md py-12 md:py-0">
            <p class="text-sm font-bold tracking-wide text-[#f6d873]">Kata Sandi Baru</p>
            <h1 class="auth-display mt-5 text-5xl leading-[.96] sm:text-6xl">Buat kata sandi baru Anda.</h1>
            <p class="mt-6 max-w-sm text-sm leading-7 text-white/65">Gunakan kata sandi yang kuat dan minimal 8 karakter agar akun sekolah Anda tetap aman.</p>
        </div>
        <p class="relative z-10 text-xs text-white/45">EDUJA · Platform operasional sekolah</p>
    </aside>
    <main class="flex items-center justify-center px-6 py-10 sm:px-10 md:px-16">
        <div class="w-full max-w-[430px]">
            <a href="{{ route('login') }}" class="mb-10 inline-flex items-center gap-2 text-sm font-semibold text-[var(--auth-ink)]/55 hover:text-[var(--auth-teal)]"><i class="bx bx-arrow-back"></i> Kembali ke halaman masuk</a>
            <div class="mb-8">
                <p class="text-sm font-bold text-[var(--auth-teal)]">Reset kata sandi</p>
                <h2 class="auth-display mt-2 text-5xl leading-none">Atur ulang sandi</h2>
            </div>
            @if($errors->any())
                <div class="mb-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert"><i class="bx bx-error-circle mt-0.5 text-lg"></i><span>{{ $errors->first() }}</span></div>
            @endif
            <form action="{{ route('password.update') }}" method="POST" class="space-y-5">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div>
                    <label for="email" class="mb-2 block text-sm font-bold">Alamat email</label>
                    <input class="auth-input w-full rounded-2xl px-4 py-3.5 text-sm" type="email" id="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email">
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-bold">Kata sandi baru</label>
                    <input class="auth-input w-full rounded-2xl px-4 py-3.5 text-sm" type="password" id="password" name="password" required placeholder="Minimal 8 karakter" autocomplete="new-password">
                </div>
                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-bold">Konfirmasi kata sandi baru</label>
                    <input class="auth-input w-full rounded-2xl px-4 py-3.5 text-sm" type="password" id="password_confirmation" name="password_confirmation" required placeholder="Ulangi kata sandi baru" autocomplete="new-password">
                </div>
                <button type="submit" class="auth-button w-full rounded-2xl py-4 text-sm font-bold text-white">Simpan kata sandi baru</button>
            </form>
        </div>
    </main>
</div>
@endsection

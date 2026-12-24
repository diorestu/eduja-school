@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
    <div>
        <p class="text-sm font-semibold text-brand-600">Pengaturan sekolah</p>
        <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">Kode Registrasi Sekolah</h1>
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Bagikan kode ini kepada guru atau wali murid agar pendaftaran akun mereka terhubung ke sekolah yang tepat.</p>
    </div>

    <section class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
        <p class="text-sm text-gray-500">{{ $school->name }}</p>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            <code id="school-registration-code" class="rounded-lg bg-gray-100 px-4 py-3 font-mono text-lg font-semibold tracking-wide text-gray-900 dark:bg-gray-800 dark:text-white">{{ $school->registration_code }}</code>
            <button type="button" id="copy-school-code" class="min-h-11 rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700" aria-label="Salin kode registrasi sekolah">Salin kode</button>
            <span id="copy-school-code-status" class="text-sm text-green-700 dark:text-green-400" role="status" aria-live="polite"></span>
        </div>
        <p class="mt-4 text-xs leading-5 text-gray-500">Kode ini dipakai pada formulir pendaftaran EDUJA. Bagikan hanya kepada orang yang memang perlu bergabung dengan sekolah.</p>
    </section>
</div>
<script>
    document.getElementById('copy-school-code')?.addEventListener('click', async () => {
        const code = document.getElementById('school-registration-code')?.textContent?.trim();
        const status = document.getElementById('copy-school-code-status');
        if (!code || !status) return;
        try {
            await navigator.clipboard.writeText(code);
            status.textContent = 'Kode berhasil disalin.';
        } catch {
            status.textContent = 'Salin kode secara manual.';
        }
    });
</script>
@endsection

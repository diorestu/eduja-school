@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb :pageTitle="$title" />

    <section class="rounded-lg border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="max-w-2xl">
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white/90">{{ $schools->isEmpty() ? 'Belum memiliki akses sekolah' : 'Pilih sekolah aktif' }}</h1>
            <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-400">
                {{ $schools->isEmpty() ? 'Hubungi admin sekolah untuk mendapatkan akses atau memeriksa pengajuan Anda.' : 'Menu dan data yang tersedia mengikuti akses Anda di sekolah yang dipilih.' }}
            </p>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse($schools as $school)
                <form action="{{ route('school.switch') }}" method="POST" class="rounded-lg border border-gray-200 bg-gray-50 p-4 transition hover:border-brand-300 hover:bg-white dark:border-gray-800 dark:bg-gray-900/40 dark:hover:border-brand-700">
                    @csrf
                    <input type="hidden" name="school_id" value="{{ $school->id }}">
                    <div class="min-h-24">
                        <h2 class="text-base font-semibold text-gray-900 dark:text-white/90">{{ $school->name }}</h2>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $school->npsn ?? 'NPSN belum diisi' }}</p>
                        <p class="mt-3 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $school->level }} · {{ $school->city ?? 'Kota belum diisi' }}</p>
                        <div class="mt-3 flex flex-wrap gap-1.5">@foreach($school->roles as $membership)<span class="rounded-full bg-brand-50 px-2.5 py-1 text-[11px] font-semibold text-brand-700 dark:bg-brand-500/10 dark:text-brand-300">{{ str_replace('_', ' ', ucfirst($membership->role)) }}</span>@endforeach</div>
                    </div>
                    <button type="submit"
                        class="mt-4 inline-flex h-10 w-full items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-semibold text-white transition hover:bg-brand-600 focus:outline-hidden focus:ring-3 focus:ring-brand-500/20 active:bg-brand-700">
                        Masuk ke sekolah
                    </button>
                </form>
            @empty
                <div class="rounded-lg border border-warning-200 bg-warning-50 p-4 text-sm text-warning-700 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-400">
                    @if($pendingSchoolNames->isNotEmpty())
                        Pengajuan akses menunggu persetujuan: {{ $pendingSchoolNames->implode(', ') }}.
                    @else
                        Akun Anda belum terhubung ke sekolah dengan akses aktif.
                    @endif
                </div>
            @endforelse
        </div>

        @if(in_array(auth()->user()->role, ['guru', 'orang_tua'], true))
            <form action="{{ route('school.join') }}" method="POST" class="mt-6 max-w-md rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/40">
                @csrf
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white/90">Gabung sekolah dengan kode</h2>
                <p class="mt-1 text-xs leading-5 text-gray-500 dark:text-gray-400">Masukkan kode registrasi yang diberikan oleh admin sekolah Anda.</p>
                <div class="mt-3 flex gap-2">
                    <input type="text" name="school_code" value="{{ old('school_code') }}" required placeholder="EDUJA-XXXXXX"
                        class="h-10 flex-1 rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    <button type="submit"
                        class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-semibold text-white transition hover:bg-brand-600 focus:outline-hidden focus:ring-3 focus:ring-brand-500/20">
                        Gabung
                    </button>
                </div>
                @error('school_code')
                    <p class="mt-2 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </form>
        @endif
    </section>
@endsection

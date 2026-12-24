@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
    <div>
        <p class="text-sm font-semibold text-brand-600">Administrasi platform</p>
        <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">Sekolah Aktif</h1>
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Daftar sekolah yang sudah aktif beserta jumlah guru dan siswa aktif.</p>
    </div>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4 dark:border-gray-800">
            <h2 class="font-semibold text-gray-900 dark:text-white">{{ number_format($schools->total()) }} sekolah</h2>
            <a href="{{ route('superadmin.dashboard') }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700">Kembali ke dashboard</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                <thead class="bg-gray-50 dark:bg-white/[0.03]"><tr>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Sekolah</th>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">NPSN</th>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Kode registrasi</th>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Lokasi</th>
                    <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Guru / GTK aktif</th>
                    <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Murid aktif</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($schools as $school)
                        <tr>
                            <td class="px-5 py-4 text-sm font-semibold text-gray-900 dark:text-white">{{ $school->name }}</td>
                            <td class="px-5 py-4 text-sm text-gray-600 dark:text-gray-300">{{ $school->npsn ?: '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-4 font-mono text-sm text-gray-700 dark:text-gray-200">{{ $school->registration_code ?: 'Belum dibuat' }}</td>
                            <td class="px-5 py-4 text-sm text-gray-600 dark:text-gray-300">{{ collect([$school->city, $school->province])->filter()->implode(', ') ?: '—' }}</td>
                            <td class="px-5 py-4 text-right text-sm font-semibold text-gray-900 dark:text-white">{{ number_format($school->active_teachers_count) }}</td>
                            <td class="px-5 py-4 text-right text-sm font-semibold text-gray-900 dark:text-white">{{ number_format($school->active_students_count) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-sm text-gray-500">Belum ada sekolah aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($schools->hasPages())
            <div class="border-t border-gray-200 px-5 py-4 dark:border-gray-800">{{ $schools->links() }}</div>
        @endif
    </section>
</div>
@endsection

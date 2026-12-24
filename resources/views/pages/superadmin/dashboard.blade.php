@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
    <div>
        <p class="text-sm font-semibold text-brand-600">Administrasi platform</p>
        <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">Dashboard Superadmin</h1>
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Kelola pengajuan sekolah baru dan pantau sekolah aktif di EDUJA.</p>
    </div>

    <section class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
            <p class="text-sm text-gray-500">Pengajuan menunggu pemeriksaan</p>
            <p class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{{ $pendingSchools->count() }}</p>
        </div>
        <a href="{{ route('superadmin.schools.index') }}" class="rounded-xl border border-gray-200 bg-white p-5 transition hover:border-brand-300 dark:border-gray-800 dark:bg-gray-900">
            <p class="text-sm text-gray-500">Sekolah aktif</p>
            <p class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{{ $activeSchools }}</p>
            <p class="mt-2 text-xs font-semibold text-brand-600">Lihat daftar sekolah aktif →</p>
        </a>
    </section>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-800">
            <h2 class="font-semibold text-gray-900 dark:text-white">Pengajuan sekolah baru</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                <thead class="bg-gray-50 dark:bg-white/[0.03]"><tr>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Nama sekolah</th>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">PIC pendaftar</th>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Tanggal pengajuan</th>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Status</th>
                    <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Tindakan</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($pendingSchools as $school)
                        @php($pic = $school->roles->first()?->user)
                        <tr>
                            <td class="px-5 py-4 text-sm font-semibold text-gray-900 dark:text-white">{{ $school->name }}</td>
                            <td class="px-5 py-4 text-sm text-gray-600 dark:text-gray-300">{{ $pic?->name ?? '—' }}<span class="block text-xs text-gray-500">{{ $pic?->email ?? '' }}</span></td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-600 dark:text-gray-300">{{ $school->created_at?->format('d M Y') }}</td>
                            <td class="px-5 py-4"><span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">Menunggu pemeriksaan</span></td>
                            <td class="px-5 py-4 text-right">
                                <form method="POST" action="{{ route('superadmin.schools.approve', $school) }}" onsubmit="return confirm('Setujui pendaftaran {{ addslashes($school->name) }}?')">
                                    @csrf
                                    <button type="submit" class="inline-flex min-h-10 items-center rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">Setujui</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-sm text-gray-500">Belum ada pengajuan sekolah baru.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 px-5 py-4 dark:border-gray-800">
            <div>
                <h2 class="font-semibold text-gray-900 dark:text-white">Daftar sekolah aktif</h2>
                <p class="text-xs text-gray-500">Menampilkan {{ $activeSchoolList->count() }} dari {{ number_format($activeSchools) }} sekolah aktif.</p>
            </div>
            <a href="{{ route('superadmin.schools.index') }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700">Lihat semua sekolah aktif</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                <thead class="bg-gray-50 dark:bg-white/[0.03]"><tr>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Sekolah</th>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">NPSN</th>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Kode registrasi</th>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">PIC / Kepala Sekolah</th>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Lokasi</th>
                    <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Guru / GTK</th>
                    <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Murid aktif</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($activeSchoolList as $school)
                        @php($leader = $school->roles->firstWhere('role', 'kepsek')?->user ?? $school->roles->first()?->user)
                        <tr>
                            <td class="px-5 py-4 text-sm font-semibold text-gray-900 dark:text-white">
                                {{ $school->name }}
                                @if($school->level || $school->ownership)
                                    <span class="block text-xs font-normal uppercase text-gray-500">{{ collect([$school->level, $school->ownership])->filter()->implode(' · ') }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-600 dark:text-gray-300">{{ $school->npsn ?: '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-4 font-mono text-sm text-gray-700 dark:text-gray-200">{{ $school->registration_code ?: 'Belum dibuat' }}</td>
                            <td class="px-5 py-4 text-sm text-gray-600 dark:text-gray-300">{{ $leader?->name ?? '—' }}@if($leader?->email)<span class="block text-xs text-gray-500">{{ $leader->email }}</span>@endif</td>
                            <td class="px-5 py-4 text-sm text-gray-600 dark:text-gray-300">{{ collect([$school->city, $school->province])->filter()->implode(', ') ?: '—' }}</td>
                            <td class="px-5 py-4 text-right text-sm font-semibold text-gray-900 dark:text-white">{{ number_format($school->active_teachers_count) }}</td>
                            <td class="px-5 py-4 text-right text-sm font-semibold text-gray-900 dark:text-white">{{ number_format($school->active_students_count) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-sm text-gray-500">Belum ada sekolah aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <a href="{{ route('academic.grades') }}" class="text-sm font-semibold text-brand-600 hover:underline">← Kembali ke Nilai & Rapor</a>
        <button type="button" onclick="window.print()" class="inline-flex h-10 items-center rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700">Cetak Rapor</button>
    </div>

    <article class="rounded-xl border border-gray-200 bg-white p-8 dark:border-gray-800 dark:bg-gray-900">
        <header class="border-b border-gray-200 pb-5 text-center dark:border-gray-800">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $school->name }}</h1>
            <p class="mt-1 text-sm text-gray-500">Laporan Hasil Belajar Murid · {{ $activeYear ? $activeYear->year.' ('.$activeYear->semester.')' : '—' }}</p>
        </header>

        <dl class="mt-6 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
            <div><dt class="text-gray-500">Nama Murid</dt><dd class="font-semibold text-gray-900 dark:text-white">{{ $student->name }}</dd></div>
            <div><dt class="text-gray-500">NIS / NISN</dt><dd class="font-semibold text-gray-900 dark:text-white">{{ $student->nis }} / {{ $student->nisn ?: '—' }}</dd></div>
            <div><dt class="text-gray-500">Kelas</dt><dd class="font-semibold text-gray-900 dark:text-white">{{ $student->schoolClasses->first()?->name ?? '—' }}</dd></div>
            <div><dt class="text-gray-500">Rata-rata Umum</dt><dd class="font-semibold text-brand-600">{{ $rows->isNotEmpty() ? number_format($rows->avg('average'), 2) : '—' }}</dd></div>
        </dl>

        <div class="mt-6 overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                <thead class="bg-gray-50 dark:bg-white/[0.03]"><tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Mata Pelajaran</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Tugas</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">UH</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">UTS</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">UAS</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Rata-rata</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($rows as $row)
                        <tr>
                            <td class="px-4 py-3 text-sm font-semibold text-gray-900 dark:text-white">{{ $row['subject'] }}</td>
                            <td class="px-4 py-3 text-right text-sm text-gray-600 dark:text-gray-300">{{ $row['tugas'] ?? '—' }}</td>
                            <td class="px-4 py-3 text-right text-sm text-gray-600 dark:text-gray-300">{{ $row['uh'] ?? '—' }}</td>
                            <td class="px-4 py-3 text-right text-sm text-gray-600 dark:text-gray-300">{{ $row['uts'] ?? '—' }}</td>
                            <td class="px-4 py-3 text-right text-sm text-gray-600 dark:text-gray-300">{{ $row['uas'] ?? '—' }}</td>
                            <td class="px-4 py-3 text-right text-sm font-bold text-gray-900 dark:text-white">{{ number_format($row['average'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada nilai tercatat untuk tahun ajaran aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>
</div>
@endsection

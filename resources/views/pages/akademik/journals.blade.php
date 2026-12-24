@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <div>
        <p class="text-sm font-semibold text-brand-600">Akademik / KBM Inti</p>
        <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">Jurnal Mengajar</h1>
    </div>

    @if(session('success'))<div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $errors->first() }}</div>@endif

    <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
        <h2 class="font-semibold text-gray-900 dark:text-white">Catat Jurnal Pertemuan</h2>
        <form method="POST" action="{{ route('academic.journals.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Tanggal
                <input type="date" name="journal_date" value="{{ now()->toDateString() }}" required class="mt-1 block h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            </label>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Kelas
                <select name="school_class_id" required class="mt-1 block h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <option value="">Pilih kelas</option>
                    @foreach($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach
                </select>
            </label>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Mata Pelajaran
                <select name="subject_id" required class="mt-1 block h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <option value="">Pilih mapel</option>
                    @foreach($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach
                </select>
            </label>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Guru
                <select name="teacher_id" class="mt-1 block h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <option value="">Opsional</option>
                    @foreach($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }}</option>@endforeach
                </select>
            </label>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300 lg:col-span-2">Materi / Topik Pertemuan
                <input type="text" name="topic" required placeholder="Contoh: Persamaan Kuadrat" class="mt-1 block h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            </label>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Jumlah Hadir
                <input type="number" name="present_count" min="0" placeholder="Opsional" class="mt-1 block h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            </label>
            <div class="flex items-end"><button type="submit" class="h-10 w-full rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700">Simpan jurnal</button></div>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300 sm:col-span-2 lg:col-span-4">Catatan
                <input type="text" name="notes" placeholder="Catatan tambahan (opsional)" class="mt-1 block h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            </label>
        </form>
    </section>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                <thead class="bg-gray-50 dark:bg-white/[0.03]"><tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Tanggal</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Kelas & Mapel</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Guru</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Topik</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">Hadir</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($journals as $journal)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $journal->journal_date?->format('d M Y') }}</td>
                            <td class="px-5 py-3 text-sm text-gray-900 dark:text-white"><strong>{{ $journal->schoolClass?->name }}</strong><span class="block text-xs text-gray-500">{{ $journal->subject?->name }}</span></td>
                            <td class="px-5 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $journal->teacher?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-sm text-gray-800 dark:text-gray-200">{{ $journal->topic }}@if($journal->notes)<span class="block text-xs text-gray-500">{{ $journal->notes }}</span>@endif</td>
                            <td class="px-5 py-3 text-right text-sm font-semibold text-gray-900 dark:text-white">{{ $journal->present_count ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-sm text-gray-500">Belum ada jurnal mengajar tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($journals->hasPages())<div class="border-t border-gray-200 px-5 py-4 dark:border-gray-800">{{ $journals->links() }}</div>@endif
    </section>
</div>
@endsection

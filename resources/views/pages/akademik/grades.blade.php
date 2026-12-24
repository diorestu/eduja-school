@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <div>
        <p class="text-sm font-semibold text-brand-600">Akademik / KBM Inti</p>
        <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">Nilai & Rapor</h1>
        <p class="mt-1 text-sm text-gray-500">Pilih kelas, mata pelajaran, dan jenis penilaian untuk mengisi nilai murid.</p>
    </div>

    @if(session('success'))<div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $errors->first() }}</div>@endif

    <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
        <form method="GET" action="{{ route('academic.grades') }}" class="grid gap-4 sm:grid-cols-4">
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Kelas
                <select name="school_class_id" required class="mt-1 block h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <option value="">Pilih kelas</option>
                    @foreach($classes as $class)<option value="{{ $class->id }}" @selected($selectedClassId === $class->id)>{{ $class->name }}</option>@endforeach
                </select>
            </label>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Mata Pelajaran
                <select name="subject_id" required class="mt-1 block h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <option value="">Pilih mapel</option>
                    @foreach($subjects as $subject)<option value="{{ $subject->id }}" @selected($selectedSubjectId === $subject->id)>{{ $subject->name }}</option>@endforeach
                </select>
            </label>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Jenis Penilaian
                <select name="assessment_type" class="mt-1 block h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    @foreach($assessmentTypes as $type)<option value="{{ $type }}" @selected($selectedType === $type)>{{ $type }}</option>@endforeach
                </select>
            </label>
            <div class="flex items-end"><button type="submit" class="h-10 w-full rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700">Tampilkan murid</button></div>
        </form>
    </section>

    @if($selectedClassId && $selectedSubjectId)
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
            <form method="POST" action="{{ route('academic.grades.store') }}">
                @csrf
                <input type="hidden" name="school_class_id" value="{{ $selectedClassId }}">
                <input type="hidden" name="subject_id" value="{{ $selectedSubjectId }}">
                <input type="hidden" name="assessment_type" value="{{ $selectedType }}">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                        <thead class="bg-gray-50 dark:bg-white/[0.03]"><tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">NIS</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Nama Murid</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Nilai (0–100)</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Catatan</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">Rapor</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse($students as $student)
                                @php($grade = $existingGrades->get($student->id))
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $student->nis }}</td>
                                    <td class="px-5 py-3 text-sm font-semibold text-gray-900 dark:text-white">{{ $student->name }}</td>
                                    <td class="px-5 py-3">
                                        <input type="number" step="0.01" min="0" max="100" name="scores[{{ $student->id }}]" value="{{ old('scores.'.$student->id, $grade?->score) }}"
                                            class="h-9 w-24 rounded-lg border border-gray-300 bg-white px-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                    </td>
                                    <td class="px-5 py-3">
                                        <input type="text" name="notes[{{ $student->id }}]" value="{{ old('notes.'.$student->id, $grade?->notes) }}" placeholder="Opsional"
                                            class="h-9 w-full min-w-44 rounded-lg border border-gray-300 bg-white px-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right">
                                        <a href="{{ route('academic.report-card', $student) }}" class="text-xs font-semibold text-brand-600 hover:underline">Lihat rapor</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-8 text-center text-sm text-gray-500">Tidak ada murid aktif di kelas ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($students->isNotEmpty())
                    <div class="flex justify-end border-t border-gray-200 px-5 py-4 dark:border-gray-800">
                        <button type="submit" class="h-10 rounded-lg bg-brand-600 px-5 text-sm font-semibold text-white hover:bg-brand-700">Simpan semua nilai</button>
                    </div>
                @endif
            </form>
        </section>
    @endif
</div>
@endsection

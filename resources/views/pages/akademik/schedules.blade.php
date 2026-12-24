@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-brand-600">Akademik / KBM Inti</p>
            <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">Jadwal Pelajaran</h1>
            <p class="mt-1 text-sm text-gray-500">Tahun ajaran aktif: {{ $activeYear ? $activeYear->year.' · '.$activeYear->semester : 'Belum ditentukan' }}</p>
        </div>
        <form method="GET" action="{{ route('academic.schedules') }}" class="flex items-center gap-2">
            <select name="school_class_id" onchange="this.form.submit()" class="h-10 rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                <option value="">Semua kelas</option>
                @foreach($classes as $class)<option value="{{ $class->id }}" @selected($selectedClassId === $class->id)>{{ $class->name }}</option>@endforeach
            </select>
        </form>
    </div>

    @if(session('success'))<div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $errors->first() }}</div>@endif

    <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
        <h2 class="font-semibold text-gray-900 dark:text-white">Tambah Jadwal</h2>
        <form method="POST" action="{{ route('academic.schedules.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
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
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Guru Pengampu
                <select name="teacher_id" class="mt-1 block h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <option value="">Opsional</option>
                    @foreach($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }}</option>@endforeach
                </select>
            </label>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Hari
                <select name="day_of_week" required class="mt-1 block h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    @foreach($days as $num => $label)<option value="{{ $num }}">{{ $label }}</option>@endforeach
                </select>
            </label>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Jam Mulai
                <input type="time" name="start_time" required value="07:00" class="mt-1 block h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            </label>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Jam Selesai
                <input type="time" name="end_time" required value="08:30" class="mt-1 block h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            </label>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Ruang
                <input type="text" name="room" placeholder="R. 101" class="mt-1 block h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            </label>
            <div class="flex items-end"><button type="submit" class="h-10 w-full rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700">Simpan jadwal</button></div>
        </form>
    </section>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                <thead class="bg-gray-50 dark:bg-white/[0.03]"><tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Hari</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Waktu</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Kelas</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Mata Pelajaran</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Guru</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Ruang</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">Aksi</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($schedules as $schedule)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3 text-sm font-semibold text-gray-900 dark:text-white">{{ $days[$schedule->day_of_week] ?? $schedule->day_of_week }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-sm text-gray-600 dark:text-gray-300">{{ substr($schedule->start_time, 0, 5) }} – {{ substr($schedule->end_time, 0, 5) }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-sm text-gray-700 dark:text-gray-200">{{ $schedule->schoolClass?->name }}</td>
                            <td class="px-5 py-3 text-sm font-semibold text-gray-900 dark:text-white">{{ $schedule->subject?->name }}</td>
                            <td class="px-5 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $schedule->teacher?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $schedule->room ?: '—' }}</td>
                            <td class="px-5 py-3 text-right">
                                <form method="POST" action="{{ route('academic.schedules.destroy', $schedule) }}" onsubmit="return confirm('Hapus jadwal ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-sm text-gray-500">Belum ada jadwal pelajaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

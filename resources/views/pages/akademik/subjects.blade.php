@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-brand-600">Akademik / KBM Inti</p>
            <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">Mata Pelajaran</h1>
        </div>
    </div>

    @if(session('success'))<div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $errors->first() }}</div>@endif

    <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
        <h2 class="font-semibold text-gray-900 dark:text-white">Tambah Mata Pelajaran</h2>
        <form method="POST" action="{{ route('academic.subjects.store') }}" class="mt-4 grid gap-4 sm:grid-cols-4">
            @csrf
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Kode
                <input type="text" name="code" value="{{ old('code') }}" placeholder="MTK" class="mt-1 block h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            </label>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300 sm:col-span-2">Nama Mata Pelajaran
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Matematika" class="mt-1 block h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            </label>
            <div class="flex items-end"><button type="submit" class="h-10 w-full rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700">Simpan</button></div>
        </form>
    </section>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-800"><h2 class="font-semibold text-gray-900 dark:text-white">{{ $subjects->count() }} mata pelajaran</h2></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                <thead class="bg-gray-50 dark:bg-white/[0.03]"><tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Kode</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Nama Mata Pelajaran</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">Aksi</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($subjects as $subject)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-sm text-gray-600 dark:text-gray-300">{{ $subject->code ?: '—' }}</td>
                            <td class="px-5 py-3 text-sm font-semibold text-gray-900 dark:text-white">{{ $subject->name }}</td>
                            <td class="px-5 py-3 text-right">
                                <form method="POST" action="{{ route('academic.subjects.destroy', $subject) }}" onsubmit="return confirm('Hapus mata pelajaran ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-5 py-8 text-center text-sm text-gray-500">Belum ada mata pelajaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

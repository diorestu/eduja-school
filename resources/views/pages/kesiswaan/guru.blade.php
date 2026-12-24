@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb pageTitle="Data GTK (Guru & Tenaga Kependidikan)" />

    @if(session('success'))
        <div class="mb-6 flex items-center gap-3.5 rounded-lg border border-green-200 bg-green-50 p-4 text-green-700 dark:border-green-500/30 dark:bg-green-500/10 dark:text-green-500">
            <span class="font-medium text-sm">{{ session('success') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('data.teachers.export') }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 bg-white px-4 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">Ekspor CSV GTK</a>
            <a href="{{ route('data.teachers.template') }}" class="inline-flex h-10 items-center rounded-lg border border-gray-300 bg-white px-4 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">Unduh Template CSV</a>
        </div>
        <form action="{{ route('data.teachers.import') }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
            @csrf
            <input type="file" name="file" accept=".csv,text/csv" required class="text-xs text-gray-600 dark:text-gray-300">
            <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-brand-600 px-4 text-xs font-semibold text-white hover:bg-brand-700">Impor CSV</button>
        </form>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Form Tambah -->
        <div class="lg:col-span-1">
            <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
                <h4 class="mb-5 font-semibold text-gray-800 text-theme-lg dark:text-white/90">
                    Tambah GTK Baru
                </h4>

                <form action="{{ route('guru.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            Nama Lengkap & Gelar
                        </label>
                        <input type="text" name="name" placeholder="Contoh: Budi Santoso, S.Pd." required
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            NIP (Nomor Induk Pegawai)
                        </label>
                        <input type="text" name="nip" placeholder="Contoh: 198001012010011001"
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            NUPTK
                        </label>
                        <input type="text" name="nuptk" placeholder="Contoh: 1234567890123001"
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            Jabatan / Peran
                        </label>
                        <div class="relative bg-transparent">
                            <select name="role_type" required
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 pr-12 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                                <option value="Guru">Guru</option>
                                <option value="Staf TU">Staf TU</option>
                                <option value="Kepala Sekolah">Kepala Sekolah</option>
                                <option value="Bendahara">Bendahara</option>
                            </select>
                            <span class="pointer-events-none absolute top-1/2 right-5 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                                <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            Tipe Kepegawaian
                        </label>
                        <div class="relative bg-transparent">
                            <select name="staff_type" required
                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 pr-12 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                                <option value="PNS">PNS</option>
                                <option value="PPPK">PPPK</option>
                                <option value="Honorer">Honorer</option>
                                <option value="Tetap Yayasan">Tetap Yayasan</option>
                            </select>
                            <span class="pointer-events-none absolute top-1/2 right-5 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                                <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                            No. Telepon
                        </label>
                        <input type="text" name="phone" placeholder="Contoh: 0812345678"
                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                    </div>

                    <div class="space-y-3 rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                        <div>
                            <p class="text-sm font-semibold text-gray-800 dark:text-white">Akun login (opsional)</p>
                            <p class="mt-1 text-xs leading-5 text-gray-500">Tautkan akun sekolah yang sudah ada atau buat akun baru agar GTK dapat masuk ke EDUJA.</p>
                        </div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Tautkan akun sekolah yang sudah ada
                            <select name="user_id" class="mt-1 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                                <option value="">Buat akun baru atau lewati</option>
                                @foreach($linkableAccounts as $account)<option value="{{ $account->id }}" @selected(old('user_id') == $account->id)>{{ $account->name }} · {{ $account->email }}</option>@endforeach
                            </select>
                        </label>
                        <p class="text-center text-xs text-gray-500">atau buat akun login baru</p>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Email login
                            <input type="email" name="account_email" value="{{ old('account_email') }}" autocomplete="off" placeholder="nama@sekolah.sch.id"
                                class="mt-1 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                        </label>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Kata sandi awal
                            <input type="password" name="account_password" minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter"
                                class="mt-1 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                        </label>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-400">Ulangi kata sandi awal
                            <input type="password" name="account_password_confirmation" minlength="8" autocomplete="new-password"
                                class="mt-1 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                        </label>
                    </div>

                    <button type="submit"
                        class="w-full rounded-lg bg-brand-500 px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-brand-600 focus:outline-hidden">
                        Simpan GTK
                    </button>
                </form>
            </div>
        </div>

        <!-- Tabel Daftar -->
        <div class="lg:col-span-2">
            <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
                <h4 class="mb-5 font-semibold text-gray-800 text-theme-lg dark:text-white/90">
                    Daftar GTK Aktif
                </h4>

                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="max-w-full overflow-x-auto custom-scrollbar">
                        <table class="w-full min-w-[600px]">
                            <thead>
                                <tr class="border-b border-gray-100 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/20">
                                    <th class="px-5 py-3 text-left">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Pegawai</p>
                                    </th>
                                    <th class="px-5 py-3 text-left">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">NIP / NUPTK</p>
                                    </th>
                                    <th class="px-5 py-3 text-left">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Jabatan</p>
                                    </th>
                                    <th class="px-5 py-3 text-left">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Tipe Kepegawaian</p>
                                    </th>
                                    <th class="px-5 py-3 text-left">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Status</p>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach($teachers as $teacher)
                                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/10">
                                        <td class="px-5 py-4">
                                            <span class="block font-medium text-gray-800 text-theme-sm dark:text-white/90">{{ $teacher->name }}</span>
                                            <span class="block text-xs text-gray-400">{{ $teacher->phone ?? '-' }}</span>
                                        </td>
                                        <td class="px-5 py-4">
                                            <span class="block text-gray-800 text-theme-sm dark:text-white/90">NIP: {{ $teacher->nip ?? '-' }}</span>
                                            <span class="block text-xs text-gray-400">NUPTK: {{ $teacher->nuptk ?? '-' }}</span>
                                        </td>
                                        <td class="px-5 py-4">
                                            <span class="text-gray-500 text-theme-sm dark:text-gray-400">
                                                {{ $teacher->role_type }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-4">
                                            <span class="text-gray-500 text-theme-sm dark:text-gray-400">
                                                {{ $teacher->staff_type }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-4">
                                            @include('pages.academic.lifecycle-history', ['personType' => 'teacher', 'person' => $teacher, 'history' => $lifecycleHistories->get($teacher->id, collect())])
                                            @include('pages.academic.person-editor', ['personType' => 'teacher', 'person' => $teacher])
                                            <form action="{{ route('guru.store') }}" method="POST" enctype="multipart/form-data" class="min-w-48 space-y-1.5">
                                                @csrf
                                                <input type="hidden" name="action" value="status">
                                                <input type="hidden" name="teacher_id" value="{{ $teacher->id }}">
                                                <label class="sr-only" for="teacher-status-{{ $teacher->id }}">Status {{ $teacher->name }}</label>
                                                <select id="teacher-status-{{ $teacher->id }}" name="status" required
                                                    class="h-8 w-full rounded-md border border-gray-300 bg-transparent px-2 text-xs text-gray-700 focus:border-brand-300 focus:outline-hidden focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                                                    @foreach(['active' => 'Aktif', 'resigned' => 'Resign', 'retired' => 'Pensiun', 'contract_ended' => 'Kontrak Selesai', 'deceased' => 'Meninggal'] as $status => $label)
                                                        <option value="{{ $status }}" @selected($teacher->status === $status)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="date" name="status_date" value="{{ optional($teacher->status_date)->format('Y-m-d') ?? now()->toDateString() }}" required
                                                    class="h-8 w-full rounded-md border border-gray-300 bg-transparent px-2 text-xs text-gray-700 focus:border-brand-300 focus:outline-hidden focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                                                <input type="text" name="status_note" value="{{ $teacher->status_note }}" placeholder="Alasan/catatan"
                                                    class="h-8 w-full rounded-md border border-gray-300 bg-transparent px-2 text-xs text-gray-700 focus:border-brand-300 focus:outline-hidden focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                                                <label class="block text-xs text-gray-500">Jika kontrak selesai, diperbarui?
                                                    <select name="contract_renewed" class="block w-full rounded border p-1 dark:bg-gray-900"><option value="0">Tidak</option><option value="1">Ya, tetap aktif</option></select>
                                                </label>
                                                <label class="block text-xs text-gray-500">Mulai kontrak baru<input type="date" name="contract_start_date" class="block w-full rounded border p-1 dark:bg-gray-900"></label>
                                                <label class="block text-xs text-gray-500">Akhir kontrak baru<input type="date" name="contract_end_date" class="block w-full rounded border p-1 dark:bg-gray-900"></label>
                                                <label class="block text-xs text-gray-500">Dokumen pendukung (opsional)<input type="file" name="status_document" accept="application/pdf,image/jpeg,image/png" class="block w-full text-xs"></label>
                                                <button type="submit" class="inline-flex h-8 items-center rounded-md bg-brand-500 px-2.5 text-xs font-semibold text-white hover:bg-brand-600 focus:outline-hidden focus:ring-2 focus:ring-brand-500/30">
                                                    Simpan status
                                                </button>
                                            </form>
                                            @include('pages.academic.appointments', ['teacher' => $teacher, 'history' => $appointments->get($teacher->id, collect())])

                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

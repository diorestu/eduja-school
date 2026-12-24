@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
    <div>
        <p class="text-sm font-semibold text-brand-600">Administrasi platform</p>
        <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">Pembayaran Langganan</h1>
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Catat tagihan berlangganan sekolah dan pantau pembayaran yang sudah diterima EDUJA.</p>
    </div>

    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $errors->first() }}</div>
    @endif

    <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
        <h2 class="font-semibold text-gray-900 dark:text-white">Catat tagihan langganan</h2>
        @if($schools->isEmpty())
            <p class="mt-3 text-sm text-gray-500">Belum ada sekolah aktif yang dapat ditagih.</p>
        @else
            <form id="subscription-note-form" method="POST" action="{{ route('superadmin.subscriptions.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                @csrf
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Sekolah
                    <select name="school_id" required class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 bg-white px-3 dark:border-gray-700 dark:bg-gray-800">
                        <option value="">Pilih sekolah</option>
                        @foreach($schools as $school)<option value="{{ $school->id }}" @selected(old('school_id') == $school->id)>{{ $school->name }}</option>@endforeach
                    </select>
                </label>
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Periode
                    <input type="month" name="billing_period" value="{{ old('billing_period', now()->format('Y-m')) }}" required class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 bg-white px-3 dark:border-gray-700 dark:bg-gray-800">
                </label>
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Nominal (Rp)
                    <input type="number" name="amount" min="1" step="0.01" value="{{ old('amount') }}" required placeholder="Contoh: 500000" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 bg-white px-3 dark:border-gray-700 dark:bg-gray-800">
                </label>
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Jatuh tempo
                    <input type="date" name="due_date" value="{{ old('due_date') }}" required class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 bg-white px-3 dark:border-gray-700 dark:bg-gray-800">
                </label>
                <div class="flex items-end"><button type="submit" class="min-h-11 w-full rounded-lg bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700">Simpan tagihan</button></div>
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300 xl:col-span-5">Catatan
                    <input name="notes" value="{{ old('notes') }}" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 bg-white px-3 dark:border-gray-700 dark:bg-gray-800" placeholder="Opsional">
                </label>
            </form>
        @endif
    </section>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-800"><h2 class="font-semibold text-gray-900 dark:text-white">Riwayat tagihan dan pembayaran</h2></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                <thead class="bg-gray-50 dark:bg-white/[0.03]"><tr>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Sekolah</th>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Periode</th>
                    <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Nominal</th>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Jatuh tempo</th>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Status</th>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Pembayaran</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($payments as $payment)
                        @php($overdue = !$payment->paid_at && $payment->due_date->lt(today()))
                        <tr>
                            <td class="px-5 py-4 text-sm font-semibold text-gray-900 dark:text-white">{{ $payment->school?->name ?? 'Sekolah dihapus' }}</td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-600 dark:text-gray-300">{{ \Carbon\Carbon::createFromFormat('Y-m', $payment->billing_period)->locale('id')->translatedFormat('F Y') }}</td>
                            <td class="whitespace-nowrap px-5 py-4 text-right text-sm text-gray-900 dark:text-white">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-600 dark:text-gray-300">{{ $payment->due_date->format('d M Y') }}</td>
                            <td class="px-5 py-4"><span class="rounded-full px-3 py-1 text-xs font-semibold {{ $payment->paid_at ? 'bg-green-50 text-green-700' : ($overdue ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700') }}">{{ $payment->paid_at ? 'Lunas' : ($overdue ? 'Terlambat' : 'Belum dibayar') }}</span></td>
                            <td class="min-w-64 px-5 py-4 text-sm text-gray-600 dark:text-gray-300">
                                @if($payment->paid_at)
                                    <span>{{ $payment->paid_at->format('d M Y') }} · {{ $payment->payment_method }}</span>
                                    @if($payment->reference)<span class="block text-xs text-gray-500">Ref: {{ $payment->reference }}</span>@endif
                                @else
                                    <form method="POST" action="{{ route('superadmin.subscriptions.paid', $payment) }}" class="flex flex-wrap items-end gap-2">
                                        @csrf
                                        <label class="text-xs">Tanggal bayar<input type="date" name="paid_at" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required class="mt-1 block min-h-9 rounded border border-gray-300 px-2 dark:border-gray-700 dark:bg-gray-800"></label>
                                        <label class="text-xs">Metode<input type="text" name="payment_method" value="Transfer Bank" maxlength="50" required class="mt-1 block min-h-9 w-28 rounded border border-gray-300 px-2 dark:border-gray-700 dark:bg-gray-800"></label>
                                        <button type="submit" class="min-h-9 rounded-lg bg-brand-600 px-3 text-xs font-semibold text-white hover:bg-brand-700">Catat lunas</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-sm text-gray-500">Belum ada tagihan langganan tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($payments->hasPages())<div class="border-t border-gray-200 px-5 py-4 dark:border-gray-800">{{ $payments->links() }}</div>@endif
    </section>
</div>
@endsection

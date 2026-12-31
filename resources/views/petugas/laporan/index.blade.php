@extends('layouts.app')

@section('title', 'Laporan Peminjaman & Pengembalian')
@section('header', 'Laporan Peminjaman & Pengembalian')

@section('content')
<div class="space-y-6">
    {{-- Filter (disembunyikan saat cetak) --}}
    <div class="no-print bg-white rounded-xl border border-slate-200 p-4 shadow-xs">
        <form method="GET" action="{{ route('petugas.laporan.index') }}" class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Dari Tanggal</label>
                <input type="date" name="dari" value="{{ $filters['dari'] }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Sampai Tanggal</label>
                <input type="date" name="sampai" value="{{ $filters['sampai'] }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua Status</option>
                    @foreach ($statusList as $st)
                        <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>{{ $st->shortLabel() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Kategori Alat</label>
                <select name="kategori" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua Kategori</option>
                    @foreach ($kategoriList as $kat)
                        <option value="{{ $kat->id_kategori }}" @selected((string) $filters['idKategori'] === (string) $kat->id_kategori)>{{ $kat->nama_kategori }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">Filter</button>
                <button type="button" onclick="window.print()" class="rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-indigo-700 cursor-pointer">
                    Cetak
                </button>
            </div>
        </form>
    </div>

    {{-- Lembar laporan (siap cetak A4) --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs print-container space-y-5">
        <div class="border-b-2 border-slate-900 pb-4 flex items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-slate-900">{{ config('dwigear.school_name') }}</h2>
                <p class="text-sm font-medium text-slate-700">Laporan Peminjaman &amp; Pengembalian Alat IT — {{ config('dwigear.app_name') }}</p>
                <p class="text-xs text-slate-500 mt-1">
                    Periode: {{ \Carbon\Carbon::parse($filters['dari'])->format('d/m/Y') }} s.d. {{ \Carbon\Carbon::parse($filters['sampai'])->format('d/m/Y') }}
                </p>
            </div>
            <div class="text-right text-xs text-slate-500">
                <p>Dicetak oleh: <strong class="text-slate-800">{{ auth()->user()->nama }}</strong></p>
                <p>Tanggal cetak: {{ now()->format('d/m/Y H:i') }}</p>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
                <p class="text-[11px] uppercase text-slate-500 font-semibold">Total Transaksi</p>
                <p class="text-lg font-bold text-slate-900">{{ $ringkasan['total_transaksi'] }}</p>
            </div>
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
                <p class="text-[11px] uppercase text-slate-500 font-semibold">Total Unit Dipinjam</p>
                <p class="text-lg font-bold text-slate-900">{{ $ringkasan['total_unit'] }}</p>
            </div>
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
                <p class="text-[11px] uppercase text-slate-500 font-semibold">Sudah Dikembalikan</p>
                <p class="text-lg font-bold text-emerald-700">{{ $ringkasan['total_dikembalikan'] }}</p>
            </div>
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
                <p class="text-[11px] uppercase text-slate-500 font-semibold">Total Denda</p>
                <p class="text-lg font-bold text-rose-600">Rp {{ number_format($ringkasan['total_denda'], 0, ',', '.') }}</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-100 text-left font-semibold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-3 py-2.5">No</th>
                        <th class="px-3 py-2.5">Transaksi</th>
                        <th class="px-3 py-2.5">Peminjam</th>
                        <th class="px-3 py-2.5">Alat (Jumlah)</th>
                        <th class="px-3 py-2.5">Tgl Pinjam</th>
                        <th class="px-3 py-2.5">Tgl Rencana</th>
                        <th class="px-3 py-2.5">Tgl Kembali</th>
                        <th class="px-3 py-2.5">Status</th>
                        <th class="px-3 py-2.5 text-right">Denda</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($transaksi as $i => $p)
                        <tr>
                            <td class="px-3 py-2.5 text-slate-500">{{ $i + 1 }}</td>
                            <td class="px-3 py-2.5 font-mono font-semibold text-slate-800">{{ $p->kode_transaksi }}</td>
                            <td class="px-3 py-2.5">
                                <span class="font-medium text-slate-900">{{ $p->peminjam->nama }}</span>
                                <span class="block text-[10px] text-slate-500">{{ $p->peminjam->kelas_unit }}</span>
                            </td>
                            <td class="px-3 py-2.5">
                                {{ $p->detail->map(fn ($d) => $d->alat->nama_alat.' ('.$d->jumlah.')')->join(', ') }}
                            </td>
                            <td class="px-3 py-2.5 whitespace-nowrap">{{ $p->tgl_pinjam->format('d/m/Y') }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap">{{ $p->tgl_rencana_kembali->format('d/m/Y') }}</td>
                            <td class="px-3 py-2.5 whitespace-nowrap">{{ $p->pengembalian?->tgl_kembali?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-3 py-2.5">{{ $p->status->shortLabel() }}</td>
                            <td class="px-3 py-2.5 text-right font-semibold whitespace-nowrap">
                                Rp {{ number_format((float) ($p->pengembalian?->denda ?? 0), 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-3 py-8 text-center text-slate-500">Tidak ada data transaksi pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-8 grid grid-cols-2 text-xs text-slate-700 hidden print-only">
            <div></div>
            <div class="text-center">
                <p>{{ config('dwigear.school_name') }}, {{ now()->format('d F Y') }}</p>
                <p class="mt-1">Petugas Laboratorium IT,</p>
                <div class="h-16"></div>
                <p class="font-semibold underline">{{ auth()->user()->nama }}</p>
            </div>
        </div>
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Detail '.$peminjaman->kode_transaksi)
@section('header', 'Detail Transaksi Peminjaman')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.peminjaman.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">← Kembali</a>
        <div class="flex items-center gap-2">
            <span class="font-mono text-sm font-semibold">{{ $peminjaman->kode_transaksi }}</span>
            <x-status-badge :status="$peminjaman->status" />
            <a href="{{ route('admin.peminjaman.edit', $peminjaman) }}" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">Edit / Koreksi</a>
        </div>
    </div>

    <div class="grid md:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs space-y-4">
            <h2 class="text-base font-semibold text-slate-900">Kode Unik Transaksi</h2>
            <x-otp-code-display :code="$peminjaman->kode_pinjam" label="6 Kode Unik Peminjaman" :copyable="true" tone="indigo" />
            <x-otp-code-display :code="$peminjaman->kode_kembali" label="6 Kode Unik Pengembalian" :copyable="true" tone="violet" />
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs space-y-2.5 text-sm">
            <h2 class="text-base font-semibold text-slate-900 mb-3">Informasi Umum</h2>
            <div class="flex justify-between"><span class="text-slate-500">Peminjam</span><span class="font-medium">{{ $peminjaman->peminjam->nama }} ({{ $peminjaman->peminjam->kelas_unit }})</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Petugas</span><span class="font-medium">{{ $peminjaman->petugas?->nama ?? '—' }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Tgl Pinjam</span><span class="font-medium">{{ $peminjaman->tgl_pinjam->format('d/m/Y') }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Rencana Kembali</span><span class="font-medium">{{ $peminjaman->tgl_rencana_kembali->format('d/m/Y') }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Stok Sedang Terpotong?</span><span class="font-semibold">{{ $peminjaman->stok_dikurangi ? 'Ya' : 'Tidak' }}</span></div>
            @if ($peminjaman->keperluan)
                <div class="pt-2 border-t border-slate-100"><p class="text-xs text-slate-500">Keperluan</p><p class="text-slate-700">{{ $peminjaman->keperluan }}</p></div>
            @endif
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-xs">
        <div class="px-5 py-3.5 border-b border-slate-200">
            <h3 class="text-sm font-semibold text-slate-900">Rincian Barang ({{ $peminjaman->detail->count() }} Jenis · {{ $peminjaman->totalUnit() }} Unit)</h3>
        </div>
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-2.5">Kode Alat</th>
                    <th class="px-5 py-2.5">Nama Alat</th>
                    <th class="px-5 py-2.5">Kategori</th>
                    <th class="px-5 py-2.5 text-right">Jumlah</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($peminjaman->detail as $detail)
                    <tr>
                        <td class="px-5 py-3 font-mono text-xs">{{ $detail->alat->kode_alat }}</td>
                        <td class="px-5 py-3 font-medium text-slate-900">{{ $detail->alat->nama_alat }}</td>
                        <td class="px-5 py-3 text-xs text-slate-600">{{ $detail->alat->kategori->nama_kategori }}</td>
                        <td class="px-5 py-3 text-right font-semibold">{{ $detail->jumlah }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

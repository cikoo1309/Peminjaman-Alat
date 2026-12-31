@extends('layouts.app')

@section('title', 'Dashboard Petugas')
@section('header', 'Dashboard Petugas Laboratorium')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
        <x-stat-card label="Perlu Disetujui" :value="$stats['menunggu_persetujuan']" accent="amber" />
        <x-stat-card label="Kode Aktif" :value="$stats['menunggu_redeem_pinjam']" accent="indigo" hint="Belum diredeem" />
        <x-stat-card label="Dipinjam" :value="$stats['sedang_dipinjam']" accent="sky" />
        <x-stat-card label="Terlambat" :value="$stats['terlambat']" accent="rose" />
        <x-stat-card label="Minta Kembali" :value="$stats['menunggu_kode_kembali']" accent="violet" hint="Butuh kode" />
        <x-stat-card label="Denda Bulan Ini" :value="'Rp '.number_format($stats['total_denda_bulan_ini'], 0, ',', '.')" accent="emerald" />
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        {{-- Antrian persetujuan --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-900">Antrian Pengajuan Baru</h2>
                <a href="{{ route('petugas.persetujuan.index', ['tab' => 'diajukan']) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Kelola semua →</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($antrianPengajuan as $p)
                    <div class="p-4 flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900">{{ $p->peminjam->nama }} <span class="font-normal text-slate-500">({{ $p->peminjam->kelas_unit }})</span></p>
                            <p class="text-xs font-mono text-slate-500">{{ $p->kode_transaksi }} · {{ $p->tgl_pinjam->format('d/m/Y') }} – {{ $p->tgl_rencana_kembali->format('d/m/Y') }}</p>
                            <div class="mt-2 flex flex-wrap gap-1">
                                @foreach ($p->detail as $d)
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] text-slate-700">{{ $d->alat->nama_alat }} × {{ $d->jumlah }}</span>
                                @endforeach
                            </div>
                        </div>
                        <form method="POST" action="{{ route('petugas.persetujuan.setujui', $p) }}" class="shrink-0">
                            @csrf
                            <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700 cursor-pointer">
                                Setujui
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="p-8 text-center text-sm text-slate-500">Tidak ada pengajuan menunggu persetujuan.</p>
                @endforelse
            </div>
        </div>

        {{-- Kode unik aktif yang menunggu redeem peminjam --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-900">Kode Unik Menunggu Redeem</h2>
                <a href="{{ route('petugas.persetujuan.index', ['tab' => 'disetujui']) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Lihat semua →</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($kodeAktif as $p)
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900">{{ $p->peminjam->nama }}</p>
                            <p class="text-xs text-slate-500">{{ $p->kode_transaksi }} · {{ $p->totalUnit() }} unit alat</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-lg font-bold tracking-widest rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 px-3 py-1">{{ $p->kode_pinjam }}</span>
                            <button type="button" onclick="copyCode('{{ $p->kode_pinjam }}', this)" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                                Salin
                            </button>
                        </div>
                    </div>
                @empty
                    <p class="p-8 text-center text-sm text-slate-500">Semua kode peminjaman sudah diredeem peminjam.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

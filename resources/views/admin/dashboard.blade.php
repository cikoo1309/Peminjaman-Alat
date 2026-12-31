@extends('layouts.app')

@section('title', 'Dashboard Admin')
@section('header', 'Dashboard Administrator')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
        <x-stat-card label="Total User" :value="$stats['total_user']" accent="indigo" />
        <x-stat-card label="Jenis Alat" :value="$stats['total_alat']" accent="sky" />
        <x-stat-card label="Total Stok" :value="$stats['total_stok']" accent="emerald" />
        <x-stat-card label="Kategori" :value="$stats['total_kategori']" accent="violet" />
        <x-stat-card label="Transaksi" :value="$stats['total_peminjaman']" accent="amber" />
        <x-stat-card label="Total Denda" :value="'Rp '.number_format($stats['total_denda'], 0, ',', '.')" accent="rose" />
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        {{-- Rekap stok per kategori (hasil query GROUP BY) --}}
        <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Rekap Alat per Kategori</h2>
                    <p class="text-xs text-slate-500">Agregasi data menggunakan SQL JOIN &amp; GROUP BY</p>
                </div>
                <a href="{{ route('admin.alat.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Kelola Alat →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kategori</th>
                            <th class="px-5 py-3 text-right">Jumlah Jenis</th>
                            <th class="px-5 py-3 text-right">Total Stok Tersedia</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rekapKategori as $row)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 font-medium text-slate-900">{{ $row->nama_kategori }}</td>
                                <td class="px-5 py-3 text-right text-slate-600">{{ $row->jumlah_jenis }}</td>
                                <td class="px-5 py-3 text-right font-semibold text-indigo-700">{{ $row->total_stok }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Log aktivitas terbaru --}}
        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-900">Aktivitas Terbaru</h2>
                <a href="{{ route('admin.log-aktivitas.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Semua Log →</a>
            </div>
            <ul class="divide-y divide-slate-100 text-xs">
                @forelse ($logTerbaru as $log)
                    <li class="px-5 py-3 space-y-0.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-slate-800">{{ $log->user?->nama ?? 'Sistem' }}</span>
                            <span class="text-slate-400">{{ $log->waktu?->diffForHumans() }}</span>
                        </div>
                        <p class="text-slate-600">{{ $log->keterangan }}</p>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-slate-500">Belum ada log aktivitas.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection

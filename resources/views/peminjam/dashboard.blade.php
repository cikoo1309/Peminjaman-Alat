@extends('layouts.app')

@section('title', 'Dashboard Peminjam')
@section('header', 'Dashboard Peminjam')

@section('content')
<div class="space-y-6">
    <div class="bg-gradient-to-r from-indigo-600 to-slate-900 rounded-2xl p-6 text-white shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <p class="text-xs font-medium uppercase tracking-wider text-indigo-200">{{ config('dwigear.app_name') }} · {{ config('dwigear.school_name') }}</p>
            <h2 class="mt-1 text-2xl font-semibold">Halo, {{ auth()->user()->nama }}!</h2>
            <p class="mt-1 text-sm text-indigo-100">Pilih beberapa alat IT sekaligus dalam satu pengajuan, lalu redeem 6 kode unik dari petugas.</p>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            <a href="{{ route('peminjam.alat.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-white px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50 transition-colors">
                Lihat Katalog Alat
            </a>
            <a href="{{ route('peminjam.peminjaman.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-500/40 ring-1 ring-inset ring-white/30 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500/60 transition-colors">
                Keranjang Pengajuan ({{ $keranjangCount }})
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <x-stat-card label="Diajukan" :value="$stats['diajukan']" accent="amber" hint="Menunggu petugas" />
        <x-stat-card label="Redeem Kode" :value="$stats['perlu_redeem_pinjam']" accent="indigo" hint="Siap ambil alat" />
        <x-stat-card label="Dipinjam" :value="$stats['sedang_dipinjam']" accent="sky" hint="Alat di tangan" />
        <x-stat-card label="Terlambat" :value="$stats['terlambat']" accent="rose" hint="Segera kembalikan" />
        <x-stat-card label="Selesai" :value="$stats['selesai']" accent="emerald" hint="Sudah kembali" />
    </div>

    <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-base font-semibold text-slate-900">Peminjaman Aktif Anda</h3>
                <p class="text-xs text-slate-500">Klik transaksi untuk memasukkan 6 kode unik atau mengajukan pengembalian.</p>
            </div>
            <a href="{{ route('peminjam.peminjaman.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">Lihat semua →</a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Transaksi</th>
                        <th class="px-5 py-3">Daftar Alat</th>
                        <th class="px-5 py-3">Jadwal</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($peminjamanAktif as $pinjam)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-900">{{ $pinjam->kode_transaksi }}</td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($pinjam->detail as $detail)
                                        <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs text-slate-700">
                                            {{ $detail->alat->nama_alat }} × {{ $detail->jumlah }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                                {{ $pinjam->tgl_pinjam->format('d/m/Y') }} – {{ $pinjam->tgl_rencana_kembali->format('d/m/Y') }}
                                @if ($pinjam->isTerlambat())
                                    <span class="block text-rose-600 font-semibold mt-0.5">Terlambat {{ $pinjam->hariTerlambatSaatIni() }} hari</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <x-status-badge :status="$pinjam->status" />
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('peminjam.peminjaman.show', $pinjam) }}"
                                   class="inline-flex items-center rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors {{ in_array($pinjam->status->value, ['disetujui', 'menunggu_kembali']) ? 'bg-indigo-600 text-white hover:bg-indigo-700' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                                    @if ($pinjam->status->value === 'disetujui')
                                        Redeem Kode Pinjam
                                    @elseif ($pinjam->status->value === 'menunggu_kembali')
                                        Redeem Kode Kembali
                                    @else
                                        Detail
                                    @endif
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-500">
                                Belum ada peminjaman aktif. <a href="{{ route('peminjam.alat.index') }}" class="text-indigo-600 font-medium hover:underline">Pilih alat di katalog</a> untuk mulai mengajukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

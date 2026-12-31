@extends('layouts.app')

@section('title', 'Peminjaman Saya')
@section('header', 'Riwayat & Status Peminjaman Saya')

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3 shadow-xs">
        <form method="GET" action="{{ route('peminjam.peminjaman.index') }}" class="flex items-center gap-2">
            <select name="status" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                <option value="">Semua Status</option>
                @foreach ($statusList as $st)
                    <option value="{{ $st->value }}" @selected($filterStatus === $st->value)>{{ $st->shortLabel() }}</option>
                @endforeach
            </select>
        </form>
        <a href="{{ route('peminjam.peminjaman.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
            + Ajukan Peminjaman Baru
        </a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Kode Transaksi</th>
                        <th class="px-5 py-3">Daftar Alat</th>
                        <th class="px-5 py-3">Tgl Pinjam / Rencana</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Denda</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($peminjamanList as $p)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <span class="font-mono text-xs font-semibold text-slate-900">{{ $p->kode_transaksi }}</span>
                                <span class="block text-[11px] text-slate-500">{{ $p->detail->count() }} jenis · {{ $p->totalUnit() }} unit</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($p->detail as $d)
                                        <span class="inline-flex rounded bg-slate-100 px-2 py-0.5 text-xs text-slate-700">{{ $d->alat->nama_alat }} × {{ $d->jumlah }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                                {{ $p->tgl_pinjam->format('d/m/Y') }} → {{ $p->tgl_rencana_kembali->format('d/m/Y') }}
                                @if ($p->isTerlambat())
                                    <span class="block text-rose-600 font-semibold mt-0.5">Terlambat {{ $p->hariTerlambatSaatIni() }} hari</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <x-status-badge :status="$p->status" />
                            </td>
                            <td class="px-5 py-3.5 text-xs font-medium whitespace-nowrap">
                                @if ($p->pengembalian && $p->pengembalian->denda > 0)
                                    <span class="text-rose-600">Rp {{ number_format((float) $p->pengembalian->denda, 0, ',', '.') }}</span>
                                @elseif ($p->isTerlambat())
                                    <span class="text-amber-700">Est. Rp {{ number_format($p->estimasiDendaSaatIni(), 0, ',', '.') }}</span>
                                @else
                                    <span class="text-slate-400">Rp 0</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('peminjam.peminjaman.show', $p) }}"
                                   class="inline-flex items-center rounded-lg px-3 py-1.5 text-xs font-semibold {{ in_array($p->status->value, ['disetujui', 'menunggu_kembali']) ? 'bg-indigo-600 text-white hover:bg-indigo-700' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                                    @if ($p->status->value === 'disetujui')
                                        Masukkan Kode Pinjam
                                    @elseif ($p->status->value === 'menunggu_kembali')
                                        Masukkan Kode Kembali
                                    @else
                                        Detail
                                    @endif
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada riwayat peminjaman.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($peminjamanList->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $peminjamanList->links() }}</div>
        @endif
    </div>
</div>
@endsection

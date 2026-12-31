@extends('layouts.app')

@section('title', 'Kelola Peminjaman')
@section('header', 'Manajemen Data Peminjaman')

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.peminjaman.index') }}" class="flex flex-wrap gap-2 flex-1">
            <input type="text" name="q" value="{{ $filters['search'] }}" placeholder="Cari kode transaksi, peminjam, kode unik..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm flex-1 min-w-[220px]">
            <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Status</option>
                @foreach ($statusList as $st)
                    <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>{{ $st->shortLabel() }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 cursor-pointer">Filter</button>
        </form>
        <a href="{{ route('admin.peminjaman.create') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 shrink-0">
            + Tambah Peminjaman
        </a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Transaksi</th>
                        <th class="px-5 py-3">Peminjam</th>
                        <th class="px-5 py-3">Alat</th>
                        <th class="px-5 py-3">Jadwal</th>
                        <th class="px-5 py-3">Kode Pinjam / Kembali</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($peminjamanList as $p)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-900">{{ $p->kode_transaksi }}</td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-900">{{ $p->peminjam->nama }}</p>
                                <p class="text-[11px] text-slate-500">{{ $p->peminjam->kelas_unit }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-700">
                                {{ $p->detail->count() }} jenis ({{ $p->totalUnit() }} unit)
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                                {{ $p->tgl_pinjam->format('d/m/Y') }} → {{ $p->tgl_rencana_kembali->format('d/m/Y') }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs">
                                <span class="text-indigo-700 font-semibold">{{ $p->kode_pinjam ?: '------' }}</span>
                                <span class="text-slate-300 mx-1">/</span>
                                <span class="text-violet-700 font-semibold">{{ $p->kode_kembali ?: '------' }}</span>
                            </td>
                            <td class="px-5 py-3.5"><x-status-badge :status="$p->status" /></td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                                <a href="{{ route('admin.peminjaman.show', $p) }}" class="inline-flex rounded-md bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">Detail</a>
                                <a href="{{ route('admin.peminjaman.edit', $p) }}" class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200">Edit</a>
                                <form method="POST" action="{{ route('admin.peminjaman.destroy', $p) }}" class="inline" onsubmit="return confirm('Hapus peminjaman {{ $p->kode_transaksi }}? Stok akan disesuaikan otomatis.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex rounded-md bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada data peminjaman.</td></tr>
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

@extends('layouts.app')

@section('title', 'Kelola Pengembalian')
@section('header', 'Manajemen Data Pengembalian')

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.pengembalian.index') }}" class="flex gap-2 flex-1 max-w-md">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari transaksi / nama peminjam..." class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 cursor-pointer">Cari</button>
        </form>
        <a href="{{ route('admin.pengembalian.create') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 shrink-0">
            + Catat Pengembalian
        </a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Transaksi</th>
                        <th class="px-5 py-3">Peminjam</th>
                        <th class="px-5 py-3">Tgl Kembali</th>
                        <th class="px-5 py-3">Kondisi</th>
                        <th class="px-5 py-3 text-right">Terlambat</th>
                        <th class="px-5 py-3 text-right">Denda</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($pengembalian as $r)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-900">{{ $r->peminjaman->kode_transaksi }}</td>
                            <td class="px-5 py-3.5">{{ $r->peminjaman->peminjam->nama }}</td>
                            <td class="px-5 py-3.5 text-xs">{{ $r->tgl_kembali->format('d/m/Y') }}</td>
                            <td class="px-5 py-3.5"><x-kondisi-badge :kondisi="$r->kondisi_kembali" /></td>
                            <td class="px-5 py-3.5 text-right text-xs">{{ $r->hari_terlambat }} hari</td>
                            <td class="px-5 py-3.5 text-right font-semibold {{ $r->denda > 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                                Rp {{ number_format((float) $r->denda, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                                <a href="{{ route('admin.pengembalian.edit', $r) }}" class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200">Edit</a>
                                <form method="POST" action="{{ route('admin.pengembalian.destroy', $r) }}" class="inline" onsubmit="return confirm('Hapus catatan pengembalian {{ $r->peminjaman->kode_transaksi }}? Status akan kembali ke Dipinjam.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex rounded-md bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada catatan pengembalian.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($pengembalian->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $pengembalian->links() }}</div>
        @endif
    </div>
</div>
@endsection

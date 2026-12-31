@extends('layouts.app')

@section('title', 'Kelola Alat IT')
@section('header', 'Manajemen Data Alat IT')

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.alat.index') }}" class="flex flex-wrap gap-2 flex-1">
            <input type="text" name="q" value="{{ $filters['search'] }}" placeholder="Cari kode / nama alat..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm flex-1 min-w-[200px]">
            <select name="kategori" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Kategori</option>
                @foreach ($kategoriList as $kat)
                    <option value="{{ $kat->id_kategori }}" @selected((string) $filters['idKategori'] === (string) $kat->id_kategori)>{{ $kat->nama_kategori }}</option>
                @endforeach
            </select>
            <select name="kondisi" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Kondisi</option>
                @foreach ($kondisiList as $k)
                    <option value="{{ $k->value }}" @selected($filters['kondisi'] === $k->value)>{{ $k->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 cursor-pointer">Filter</button>
        </form>
        <a href="{{ route('admin.alat.create') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 shrink-0">
            + Tambah Alat
        </a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Kode</th>
                        <th class="px-5 py-3">Nama Alat</th>
                        <th class="px-5 py-3">Kategori</th>
                        <th class="px-5 py-3">Kondisi</th>
                        <th class="px-5 py-3 text-right">Stok</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($alatList as $item)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-700">{{ $item->kode_alat }}</td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if ($item->fotoUrl())
                                        <img src="{{ $item->fotoUrl() }}" alt="{{ $item->nama_alat }}" class="h-10 w-10 rounded-lg object-cover border border-slate-200 shrink-0">
                                    @endif
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-900">{{ $item->nama_alat }}</p>
                                        @if ($item->spesifikasi)
                                            <p class="text-xs text-slate-500 truncate max-w-xs">{{ $item->spesifikasi }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">{{ $item->kategori->nama_kategori }}</td>
                            <td class="px-5 py-3.5"><x-kondisi-badge :kondisi="$item->kondisi" /></td>
                            <td class="px-5 py-3.5 text-right">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->stok > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $item->stok }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                                <a href="{{ route('admin.alat.edit', $item) }}" class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200">Edit</a>
                                <form method="POST" action="{{ route('admin.alat.destroy', $item) }}" class="inline" onsubmit="return confirm('Hapus alat {{ $item->nama_alat }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex rounded-md bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Data alat tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($alatList->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $alatList->links() }}</div>
        @endif
    </div>
</div>
@endsection

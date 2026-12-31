@extends('layouts.app')

@section('title', 'Kelola Kategori')
@section('header', 'Manajemen Kategori Alat')

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.kategori.index') }}" class="flex gap-2 flex-1 max-w-md">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama kategori..." class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 cursor-pointer">Cari</button>
        </form>
        <a href="{{ route('admin.kategori.create') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 shrink-0">
            + Tambah Kategori
        </a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama Kategori</th>
                        <th class="px-5 py-3">Deskripsi</th>
                        <th class="px-5 py-3 text-right">Jumlah Alat</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($kategori as $kat)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $kat->nama_kategori }}</td>
                            <td class="px-5 py-3.5 text-slate-600 text-xs">{{ $kat->deskripsi ?: '—' }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold text-indigo-700">{{ $kat->alat_count }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                                <a href="{{ route('admin.kategori.edit', $kat) }}" class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200">Edit</a>
                                <form method="POST" action="{{ route('admin.kategori.destroy', $kat) }}" class="inline" onsubmit="return confirm('Hapus kategori {{ $kat->nama_kategori }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex rounded-md bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-slate-500">Belum ada data kategori.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($kategori->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $kategori->links() }}</div>
        @endif
    </div>
</div>
@endsection

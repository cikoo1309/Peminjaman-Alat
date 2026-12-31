@extends('layouts.app')

@section('title', 'Katalog Alat IT')
@section('header', 'Katalog Alat IT')

@section('content')
<div class="space-y-6">
    {{-- Banner keranjang multi-alat --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white rounded-xl border border-slate-200 p-4 shadow-xs">
        <form method="GET" action="{{ route('peminjam.alat.index') }}" class="flex-1 grid sm:grid-cols-3 gap-3">
            <input type="text"
                   name="q"
                   value="{{ $filters['search'] }}"
                   placeholder="Cari PC, monitor, keyboard, mouse..."
                   class="sm:col-span-2 rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
            <div class="flex gap-2">
                <select name="kategori" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                    <option value="">Semua Kategori</option>
                    @foreach ($kategoriList as $kat)
                        <option value="{{ $kat->id_kategori }}" @selected((string) $filters['idKategori'] === (string) $kat->id_kategori)>
                            {{ $kat->nama_kategori }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 cursor-pointer">
                    Cari
                </button>
            </div>
        </form>

        <a href="{{ route('peminjam.peminjaman.create') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 transition-colors shrink-0">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" /></svg>
            Ajukan ({{ $keranjangCount }} Jenis · {{ $keranjangTotalUnit }} Unit)
        </a>
    </div>

    {{-- Grid kartu alat --}}
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
        @forelse ($alatList as $alat)
            @php
                $diKeranjang = (int) ($keranjang[$alat->id_alat] ?? 0);
                $bisaDipinjam = $alat->tersedia();
            @endphp
            <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs flex flex-col overflow-hidden {{ ! $bisaDipinjam ? 'opacity-75' : '' }}">
                <div class="h-36 bg-gradient-to-br from-slate-100 to-indigo-50 flex items-center justify-center overflow-hidden relative">
                    @if ($alat->fotoUrl())
                        <img src="{{ $alat->fotoUrl() }}" alt="{{ $alat->nama_alat }}" class="h-full w-full object-cover">
                    @else
                        <svg class="w-12 h-12 text-indigo-300" fill="none" viewBox="0 0 24 24" stroke-width="1.3" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25" />
                        </svg>
                    @endif
                    <span class="absolute top-2.5 left-2.5 rounded-md bg-white/90 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-700 shadow-2xs">
                        {{ $alat->kode_alat }}
                    </span>
                    <span class="absolute top-2.5 right-2.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $alat->stok > 0 ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white' }}">
                        Stok: {{ $alat->stok }}
                    </span>
                </div>

                <div class="p-4 flex-1 flex flex-col">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <span class="text-[11px] font-semibold uppercase tracking-wide text-indigo-600 truncate">{{ $alat->kategori->nama_kategori }}</span>
                        <x-kondisi-badge :kondisi="$alat->kondisi" />
                    </div>
                    <h3 class="text-sm font-semibold text-slate-900 leading-snug">{{ $alat->nama_alat }}</h3>
                    <p class="mt-1 text-xs text-slate-500 line-clamp-2 flex-1">{{ $alat->spesifikasi ?: 'Tidak ada catatan spesifikasi.' }}</p>

                    <div class="mt-4 pt-3 border-t border-slate-100">
                        @if ($bisaDipinjam)
                            <form method="POST" action="{{ route('peminjam.keranjang.store') }}" class="flex items-center gap-2">
                                @csrf
                                <input type="hidden" name="id_alat" value="{{ $alat->id_alat }}">
                                <input type="number"
                                       name="jumlah"
                                       value="1"
                                       min="1"
                                       max="{{ $alat->stok }}"
                                       class="w-16 rounded-lg border border-slate-300 px-2 py-1.5 text-center text-sm focus:border-indigo-500 focus:outline-none">
                                <button type="submit"
                                        class="flex-1 rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors cursor-pointer {{ $diKeranjang > 0 ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'bg-indigo-600 text-white hover:bg-indigo-700' }}">
                                    {{ $diKeranjang > 0 ? "+ Tambah ($diKeranjang di keranjang)" : '+ Tambah ke Pengajuan' }}
                                </button>
                            </form>
                        @else
                            <button type="button" disabled class="w-full rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-400 cursor-not-allowed">
                                {{ $alat->stok <= 0 ? 'Stok Habis' : 'Tidak Tersedia (Rusak Berat)' }}
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-xl border border-slate-200 p-12 text-center text-slate-500">
                Tidak ada alat IT yang sesuai dengan filter pencarian.
            </div>
        @endforelse
    </div>

    <div>{{ $alatList->links() }}</div>
</div>
@endsection

@extends('layouts.app')

@section('title', $isEdit ? 'Edit Alat IT' : 'Tambah Alat IT')
@section('header', $isEdit ? 'Edit Data Alat IT' : 'Tambah Alat IT Baru')

@section('content')
<div class="max-w-2xl bg-white rounded-xl border border-slate-200 p-6 shadow-xs">
    <form method="POST" action="{{ $isEdit ? route('admin.alat.update', $alat) : route('admin.alat.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="kode_alat" class="block text-sm font-medium text-slate-700 mb-1">Kode Alat *</label>
                <input id="kode_alat" type="text" name="kode_alat" value="{{ old('kode_alat', $alat->kode_alat) }}" placeholder="DG-MN-003" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono">
            </div>
            <div>
                <label for="id_kategori" class="block text-sm font-medium text-slate-700 mb-1">Kategori *</label>
                <select id="id_kategori" name="id_kategori" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                    <option value="">-- Pilih Kategori --</option>
                    @foreach ($kategoriList as $kat)
                        <option value="{{ $kat->id_kategori }}" @selected((string) old('id_kategori', $alat->id_kategori) === (string) $kat->id_kategori)>{{ $kat->nama_kategori }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label for="nama_alat" class="block text-sm font-medium text-slate-700 mb-1">Nama Alat *</label>
            <input id="nama_alat" type="text" name="nama_alat" value="{{ old('nama_alat', $alat->nama_alat) }}" placeholder="Contoh: Monitor LG 24MK600 24 inch IPS" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
        </div>

        <div>
            <label for="spesifikasi" class="block text-sm font-medium text-slate-700 mb-1">Spesifikasi</label>
            <textarea id="spesifikasi" name="spesifikasi" rows="2" class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">{{ old('spesifikasi', $alat->spesifikasi) }}</textarea>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="kondisi" class="block text-sm font-medium text-slate-700 mb-1">Kondisi *</label>
                <select id="kondisi" name="kondisi" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                    @foreach ($kondisiList as $k)
                        <option value="{{ $k->value }}" @selected(old('kondisi', $alat->kondisi?->value) === $k->value)>{{ $k->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="stok" class="block text-sm font-medium text-slate-700 mb-1">Stok Tersedia *</label>
                <input id="stok" type="number" name="stok" min="0" value="{{ old('stok', $alat->stok) }}" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
            </div>
        </div>

        <div>
            <label for="foto" class="block text-sm font-medium text-slate-700 mb-1">Foto Alat (Opsional, JPG/PNG/WebP maks. 2MB)</label>
            <input id="foto" type="file" name="foto" accept=".jpg,.jpeg,.png,.webp" class="w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100">
            @if ($isEdit && $alat->fotoUrl())
                <img src="{{ $alat->fotoUrl() }}" alt="{{ $alat->nama_alat }}" class="mt-3 h-24 rounded-lg border border-slate-200 object-cover">
            @endif
        </div>

        <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
            <a href="{{ route('admin.alat.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700 cursor-pointer">
                {{ $isEdit ? 'Simpan Perubahan' : 'Tambah Alat' }}
            </button>
        </div>
    </form>
</div>
@endsection

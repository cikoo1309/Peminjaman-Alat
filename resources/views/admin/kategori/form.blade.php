@extends('layouts.app')

@section('title', $isEdit ? 'Edit Kategori' : 'Tambah Kategori')
@section('header', $isEdit ? 'Edit Kategori Alat' : 'Tambah Kategori Baru')

@section('content')
<div class="max-w-xl bg-white rounded-xl border border-slate-200 p-6 shadow-xs">
    <form method="POST" action="{{ $isEdit ? route('admin.kategori.update', $kategori) : route('admin.kategori.store') }}" class="space-y-4">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div>
            <label for="nama_kategori" class="block text-sm font-medium text-slate-700 mb-1">Nama Kategori *</label>
            <input id="nama_kategori" type="text" name="nama_kategori" value="{{ old('nama_kategori', $kategori->nama_kategori) }}" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
        </div>

        <div>
            <label for="deskripsi" class="block text-sm font-medium text-slate-700 mb-1">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi" rows="3" class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">{{ old('deskripsi', $kategori->deskripsi) }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
            <a href="{{ route('admin.kategori.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700 cursor-pointer">
                {{ $isEdit ? 'Simpan Perubahan' : 'Tambah Kategori' }}
            </button>
        </div>
    </form>
</div>
@endsection

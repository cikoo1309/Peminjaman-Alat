@extends('layouts.app')

@section('title', $isEdit ? 'Edit User' : 'Tambah User')
@section('header', $isEdit ? 'Edit Data User' : 'Tambah User Baru')

@section('content')
<div class="max-w-2xl bg-white rounded-xl border border-slate-200 p-6 shadow-xs">
    <form method="POST" action="{{ $isEdit ? route('admin.users.update', $user) : route('admin.users.store') }}" class="space-y-4">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="nama" class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap *</label>
                <input id="nama" type="text" name="nama" value="{{ old('nama', $user->nama) }}" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="username" class="block text-sm font-medium text-slate-700 mb-1">Username *</label>
                <input id="username" type="text" name="username" value="{{ old('username', $user->username) }}" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono">
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1">
                    Password {{ $isEdit ? '(kosongkan jika tidak diubah)' : '*' }}
                </label>
                <input id="password" type="password" name="password" {{ $isEdit ? '' : 'required' }} class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="role" class="block text-sm font-medium text-slate-700 mb-1">Role *</label>
                <select id="role" name="role" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                    @foreach ($roles as $r)
                        <option value="{{ $r->value }}" @selected(old('role', $user->role?->value) === $r->value)>{{ $r->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid sm:grid-cols-3 gap-4">
            <div>
                <label for="kelas_unit" class="block text-sm font-medium text-slate-700 mb-1">Kelas / Unit</label>
                <input id="kelas_unit" type="text" name="kelas_unit" value="{{ old('kelas_unit', $user->kelas_unit) }}" placeholder="XII RPL 1" class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="kontak" class="block text-sm font-medium text-slate-700 mb-1">Kontak / WA</label>
                <input id="kontak" type="text" name="kontak" value="{{ old('kontak', $user->kontak) }}" placeholder="0812..." class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="status" class="block text-sm font-medium text-slate-700 mb-1">Status Akun *</label>
                <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                    <option value="aktif" @selected(old('status', $user->status) === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(old('status', $user->status) === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
            <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700 cursor-pointer">
                {{ $isEdit ? 'Simpan Perubahan' : 'Tambah User' }}
            </button>
        </div>
    </form>
</div>
@endsection

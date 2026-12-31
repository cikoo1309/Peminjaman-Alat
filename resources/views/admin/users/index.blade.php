@extends('layouts.app')

@section('title', 'Kelola User')
@section('header', 'Manajemen Data User')

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap gap-2 flex-1">
            <input type="text" name="q" value="{{ $filters['search'] }}" placeholder="Cari nama, username, kelas..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm flex-1 min-w-[200px]">
            <select name="role" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Role</option>
                @foreach ($roles as $r)
                    <option value="{{ $r->value }}" @selected($filters['role'] === $r->value)>{{ $r->label() }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Status</option>
                <option value="aktif" @selected($filters['status'] === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected($filters['status'] === 'nonaktif')>Nonaktif</option>
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 cursor-pointer">Filter</button>
        </form>
        <a href="{{ route('admin.users.create') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 shrink-0">
            + Tambah User
        </a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama &amp; Username</th>
                        <th class="px-5 py-3">Role</th>
                        <th class="px-5 py-3">Kelas / Unit</th>
                        <th class="px-5 py-3">Kontak</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Riwayat Pinjam</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $u)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $u->nama }}</p>
                                <p class="text-xs font-mono text-slate-500">{{ '@' . $u->username }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">{{ $u->role->label() }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 text-xs">{{ $u->kelas_unit ?: '—' }}</td>
                            <td class="px-5 py-3.5 text-slate-600 text-xs">{{ $u->kontak ?: '—' }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $u->status === 'aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ ucfirst($u->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right text-xs text-slate-600">{{ $u->peminjaman_count }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                                <a href="{{ route('admin.users.edit', $u) }}" class="inline-flex rounded-md bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200">Edit</a>
                                <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline" onsubmit="return confirm('Hapus user {{ $u->nama }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex rounded-md bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">Data user tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $users->links() }}</div>
        @endif
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('header', 'Riwayat Log Aktivitas Sistem')

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs">
        <form method="GET" action="{{ route('admin.log-aktivitas.index') }}" class="flex flex-wrap gap-2">
            <input type="text" name="q" value="{{ $filters['search'] }}" placeholder="Cari nama user atau keterangan..." class="flex-1 min-w-[220px] rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="aksi" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Aksi</option>
                @foreach ($daftarAksi as $aksiItem)
                    <option value="{{ $aksiItem }}" @selected($filters['aksi'] === $aksiItem)>{{ $aksiItem }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 cursor-pointer">Filter</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-5 py-3">Pengguna</th>
                        <th class="px-5 py-3">Aksi</th>
                        <th class="px-5 py-3">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 text-xs text-slate-500 whitespace-nowrap">{{ $log->waktu?->format('d/m/Y H:i:s') }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                <span class="font-medium text-slate-900">{{ $log->user?->nama ?? 'Sistem / Trigger DB' }}</span>
                                @if ($log->user)
                                    <span class="block text-[11px] text-slate-500">{{ $log->user->role->label() }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                <span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-medium text-slate-700">{{ $log->aksi }}</span>
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-700">{{ $log->keterangan }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-slate-500">Belum ada catatan aktivitas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', $isEdit ? 'Edit Pengembalian' : 'Catat Pengembalian')
@section('header', $isEdit ? 'Edit Catatan Pengembalian' : 'Catat Pengembalian Baru')

@section('content')
<div class="max-w-xl bg-white rounded-xl border border-slate-200 p-6 shadow-xs">
    <form method="POST" action="{{ $isEdit ? route('admin.pengembalian.update', $pengembalian) : route('admin.pengembalian.store') }}" class="space-y-4">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div>
            <label for="id_peminjaman" class="block text-sm font-medium text-slate-700 mb-1">Transaksi Peminjaman *</label>
            <select id="id_peminjaman" name="id_peminjaman" @disabled($isEdit) required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm disabled:bg-slate-100">
                @foreach ($peminjamanAktif as $p)
                    <option value="{{ $p->id_peminjaman }}" @selected((int) old('id_peminjaman', $pengembalian->id_peminjaman) === (int) $p->id_peminjaman)>
                        {{ $p->kode_transaksi }} — {{ $p->peminjam->nama }} (JT: {{ $p->tgl_rencana_kembali->format('d/m/Y') }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="tgl_kembali" class="block text-sm font-medium text-slate-700 mb-1">Tanggal Kembali Aktual *</label>
                <input id="tgl_kembali" type="date" name="tgl_kembali" value="{{ old('tgl_kembali', $pengembalian->tgl_kembali?->toDateString()) }}" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="kondisi_kembali" class="block text-sm font-medium text-slate-700 mb-1">Kondisi Alat *</label>
                <select id="kondisi_kembali" name="kondisi_kembali" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                    @foreach ($kondisiList as $k)
                        <option value="{{ $k->value }}" @selected(old('kondisi_kembali', $pengembalian->kondisi_kembali?->value) === $k->value)>{{ $k->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label for="catatan" class="block text-sm font-medium text-slate-700 mb-1">Catatan</label>
            <textarea id="catatan" name="catatan" rows="2" class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">{{ old('catatan', $pengembalian->catatan) }}</textarea>
            <p class="mt-1 text-xs text-slate-500">Hari terlambat &amp; denda (Rp {{ number_format((int) config('dwigear.denda_per_hari'), 0, ',', '.') }}/hari) dihitung otomatis oleh sistem.</p>
        </div>

        <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
            <a href="{{ route('admin.pengembalian.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700 cursor-pointer">
                {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pengembalian' }}
            </button>
        </div>
    </form>
</div>
@endsection

@extends('layouts.app')

@section('title', $isEdit ? 'Edit Peminjaman' : 'Tambah Peminjaman')
@section('header', $isEdit ? 'Koreksi Data Peminjaman' : 'Tambah Data Peminjaman')

@section('content')
@php
    $existingItems = $isEdit
        ? $peminjaman->detail->map(fn ($d) => ['id_alat' => $d->id_alat, 'jumlah' => $d->jumlah])->values()->all()
        : [['id_alat' => '', 'jumlah' => 1]];

    $optionsHtml = '';
    foreach ($alatList as $alat) {
        $label = e($alat->nama_alat.' ('.$alat->kode_alat.') — Stok: '.$alat->stok);
        $optionsHtml .= "<option value=\"{$alat->id_alat}\">{$label}</option>";
    }
@endphp

<div class="max-w-3xl bg-white rounded-xl border border-slate-200 p-6 shadow-xs">
    <form method="POST" action="{{ $isEdit ? route('admin.peminjaman.update', $peminjaman) : route('admin.peminjaman.store') }}" class="space-y-5">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="id_user" class="block text-sm font-medium text-slate-700 mb-1">Peminjam *</label>
                <select id="id_user" name="id_user" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                    <option value="">-- Pilih Peminjam --</option>
                    @foreach ($peminjamList as $u)
                        <option value="{{ $u->id_user }}" @selected((string) old('id_user', $peminjaman->id_user) === (string) $u->id_user)>
                            {{ $u->nama }} ({{ $u->kelas_unit ?: 'Peminjam' }})
                        </option>
                    @endforeach
                </select>
            </div>

            @if ($isEdit)
                <div>
                    <label for="status" class="block text-sm font-medium text-slate-700 mb-1">Status Transaksi *</label>
                    <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                        @foreach ($statusList as $st)
                            <option value="{{ $st->value }}" @selected(old('status', $peminjaman->status?->value) === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="tgl_pinjam" class="block text-sm font-medium text-slate-700 mb-1">Tanggal Pinjam *</label>
                <input id="tgl_pinjam" type="date" name="tgl_pinjam" value="{{ old('tgl_pinjam', $peminjaman->tgl_pinjam?->toDateString()) }}" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="tgl_rencana_kembali" class="block text-sm font-medium text-slate-700 mb-1">Tanggal Rencana Kembali *</label>
                <input id="tgl_rencana_kembali" type="date" name="tgl_rencana_kembali" value="{{ old('tgl_rencana_kembali', $peminjaman->tgl_rencana_kembali?->toDateString()) }}" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
            </div>
        </div>

        <div class="space-y-3">
            <label class="block text-sm font-medium text-slate-700">Daftar Alat IT *</label>
            <div id="admin-items-container" class="space-y-2.5">
                @foreach ($existingItems as $idx => $row)
                    <div class="item-row flex items-center gap-2">
                        <select name="items[{{ $idx }}][id_alat]" required class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">-- Pilih Alat IT --</option>
                            @foreach ($alatList as $alat)
                                <option value="{{ $alat->id_alat }}" @selected((int) $row['id_alat'] === (int) $alat->id_alat)>
                                    {{ $alat->nama_alat }} ({{ $alat->kode_alat }}) — Stok: {{ $alat->stok }}
                                </option>
                            @endforeach
                        </select>
                        <input type="number" name="items[{{ $idx }}][jumlah]" value="{{ $row['jumlah'] }}" min="1" required class="w-20 rounded-lg border border-slate-300 px-2.5 py-2 text-center text-sm">
                        <button type="button" onclick="removeAdminRow(this)" class="rounded-lg p-2 text-rose-600 hover:bg-rose-50 cursor-pointer">×</button>
                    </div>
                @endforeach
            </div>
            <button type="button" onclick="addAdminRow()" class="rounded-lg border border-dashed border-indigo-400 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 cursor-pointer">
                + Tambah Alat
            </button>
        </div>

        <div>
            <label for="keperluan" class="block text-sm font-medium text-slate-700 mb-1">Keperluan</label>
            <textarea id="keperluan" name="keperluan" rows="2" class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">{{ old('keperluan', $peminjaman->keperluan) }}</textarea>
        </div>

        @if ($isEdit)
            <div>
                <label for="alasan_tolak" class="block text-sm font-medium text-slate-700 mb-1">Alasan Tolak (jika status Ditolak)</label>
                <input id="alasan_tolak" type="text" name="alasan_tolak" value="{{ old('alasan_tolak', $peminjaman->alasan_tolak) }}" class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
            </div>
        @endif

        <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
            <a href="{{ route('admin.peminjaman.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700 cursor-pointer">
                {{ $isEdit ? 'Simpan Koreksi' : 'Simpan Peminjaman' }}
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    let adminItemIdx = {{ count($existingItems) }};
    const adminAlatOptions = @json($optionsHtml);

    function addAdminRow() {
        const container = document.getElementById('admin-items-container');
        const div = document.createElement('div');
        div.className = 'item-row flex items-center gap-2';
        div.innerHTML = `
            <select name="items[${adminItemIdx}][id_alat]" required class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">-- Pilih Alat IT --</option>
                ${adminAlatOptions}
            </select>
            <input type="number" name="items[${adminItemIdx}][jumlah]" value="1" min="1" required class="w-20 rounded-lg border border-slate-300 px-2.5 py-2 text-center text-sm">
            <button type="button" onclick="removeAdminRow(this)" class="rounded-lg p-2 text-rose-600 hover:bg-rose-50 cursor-pointer">×</button>
        `;
        container.appendChild(div);
        adminItemIdx++;
    }

    function removeAdminRow(btn) {
        if (document.querySelectorAll('#admin-items-container .item-row').length <= 1) return;
        btn.closest('.item-row').remove();
    }
</script>
@endpush
@endsection

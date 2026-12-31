@extends('layouts.app')

@section('title', 'Ajukan Peminjaman')
@section('header', 'Ajukan Peminjaman Multi-Alat')

@section('content')
<div class="grid lg:grid-cols-12 gap-6">
    {{-- Kolom kiri: daftar alat yang akan diajukan (campur banyak barang) --}}
    <div class="lg:col-span-8 space-y-4">
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Daftar Barang yang Diajukan</h2>
                    <p class="text-xs text-slate-500">Anda bisa mencampurkan PC, Monitor, Keyboard, Mouse, Headset, dll. dalam satu pengajuan.</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('peminjam.alat.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        + Pilih dari Katalog
                    </a>
                    @if ($cartItems->isNotEmpty())
                        <form method="POST" action="{{ route('peminjam.keranjang.clear') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                Kosongkan
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <form id="form-pengajuan" method="POST" action="{{ route('peminjam.peminjaman.store') }}" class="p-5 space-y-5">
                @csrf

                <div id="items-container" class="space-y-3">
                    @forelse ($cartItems as $idx => $row)
                        <div class="item-row flex flex-col sm:flex-row sm:items-center gap-3 p-3.5 rounded-xl border border-slate-200 bg-slate-50/70">
                            <div class="flex-1 min-w-0">
                                <input type="hidden" name="items[{{ $idx }}][id_alat]" value="{{ $row['alat']->id_alat }}">
                                <p class="text-sm font-semibold text-slate-900 truncate">{{ $row['alat']->nama_alat }}</p>
                                <p class="text-xs text-slate-500">
                                    <span class="font-mono">{{ $row['alat']->kode_alat }}</span> · {{ $row['alat']->kategori->nama_kategori }} · Stok tersedia: <span class="font-semibold text-emerald-700">{{ $row['alat']->stok }}</span>
                                </p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <label class="text-xs text-slate-600">Qty</label>
                                <input type="number"
                                       name="items[{{ $idx }}][jumlah]"
                                       value="{{ $row['jumlah'] }}"
                                       min="1"
                                       max="{{ $row['alat']->stok }}"
                                       required
                                       class="w-20 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-center text-sm font-medium focus:border-indigo-500 focus:outline-none">
                                <button type="button"
                                        onclick="removeRow(this)"
                                        class="rounded-lg p-2 text-rose-600 hover:bg-rose-100 cursor-pointer"
                                        title="Hapus baris">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="item-row flex flex-col sm:flex-row sm:items-center gap-3 p-3.5 rounded-xl border border-slate-200 bg-slate-50/70">
                            <div class="flex-1 min-w-0">
                                <select name="items[0][id_alat]" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                                    <option value="">-- Pilih Alat IT --</option>
                                    @foreach ($alatTersedia as $alat)
                                        <option value="{{ $alat->id_alat }}">
                                            {{ $alat->nama_alat }} ({{ $alat->kode_alat }}) — Stok: {{ $alat->stok }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <label class="text-xs text-slate-600">Qty</label>
                                <input type="number" name="items[0][jumlah]" value="1" min="1" required class="w-20 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-center text-sm font-medium focus:border-indigo-500 focus:outline-none">
                                <button type="button" onclick="removeRow(this)" class="rounded-lg p-2 text-rose-600 hover:bg-rose-100 cursor-pointer" title="Hapus baris">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                                </button>
                            </div>
                        </div>
                    @endforelse
                </div>

                <button type="button" onclick="addItemRow()"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-dashed border-indigo-400 bg-indigo-50/60 px-3.5 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 transition-colors cursor-pointer">
                    + Tambah Jenis Alat Lain ke Pengajuan Ini
                </button>

                <div class="grid sm:grid-cols-2 gap-4 pt-4 border-t border-slate-200">
                    <div>
                        <label for="tgl_pinjam" class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Pinjam</label>
                        <input id="tgl_pinjam" type="date" name="tgl_pinjam" value="{{ old('tgl_pinjam', now()->toDateString()) }}" required
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                    </div>
                    <div>
                        <label for="tgl_rencana_kembali" class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Rencana Kembali</label>
                        <input id="tgl_rencana_kembali" type="date" name="tgl_rencana_kembali" value="{{ old('tgl_rencana_kembali', now()->addDays(2)->toDateString()) }}" required
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                    </div>
                </div>

                <div>
                    <label for="keperluan" class="block text-sm font-medium text-slate-700 mb-1.5">Keperluan Peminjaman</label>
                    <textarea id="keperluan" name="keperluan" rows="3" placeholder="Contoh: Praktikum Pemrograman Web kelas XII RPL 1 di Lab 2"
                              class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">{{ old('keperluan') }}</textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ route('peminjam.peminjaman.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Batal
                    </a>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition-colors cursor-pointer">
                        Konfirmasi & Kirim Pengajuan
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Kolom kanan: pratinjau alur 6 kode unik --}}
    <div class="lg:col-span-4 space-y-4">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-4">
            <h3 class="text-sm font-semibold text-slate-900">Alur 6 Kode Unik DwiGear</h3>
            <ol class="space-y-3 text-xs text-slate-600">
                <li class="flex gap-3">
                    <span class="h-6 w-6 rounded-full bg-indigo-100 text-indigo-700 font-bold flex items-center justify-center shrink-0">1</span>
                    <span>Kirim pengajuan (boleh campur banyak barang sekaligus). Muncul <strong>6 kotak kode kosong</strong>.</span>
                </li>
                <li class="flex gap-3">
                    <span class="h-6 w-6 rounded-full bg-indigo-100 text-indigo-700 font-bold flex items-center justify-center shrink-0">2</span>
                    <span>Petugas menyetujui pengajuan → sistem otomatis memotong stok &amp; menampilkan <strong>6 kode unik peminjaman</strong> di laman petugas.</span>
                </li>
                <li class="flex gap-3">
                    <span class="h-6 w-6 rounded-full bg-indigo-100 text-indigo-700 font-bold flex items-center justify-center shrink-0">3</span>
                    <span>Masukkan (redeem) 6 kode tersebut di laman peminjaman Anda untuk mengambil alat.</span>
                </li>
                <li class="flex gap-3">
                    <span class="h-6 w-6 rounded-full bg-violet-100 text-violet-700 font-bold flex items-center justify-center shrink-0">4</span>
                    <span>Saat mengembalikan, klik <em>Ajukan Pengembalian</em>, serahkan alat ke petugas, lalu redeem <strong>6 kode unik pengembalian</strong>.</span>
                </li>
            </ol>
            <div class="pt-3 border-t border-slate-100">
                <x-otp-code-display label="Pratinjau 6 Kotak Kode (Kosong)" :code="null" />
            </div>
        </div>
    </div>
</div>

@php
    $optionsHtml = '';
    foreach ($alatTersedia as $alat) {
        $label = e($alat->nama_alat.' ('.$alat->kode_alat.') — Stok: '.$alat->stok);
        $optionsHtml .= "<option value=\"{$alat->id_alat}\">{$label}</option>";
    }
@endphp

@push('scripts')
<script>
    let itemIndex = {{ max(1, $cartItems->count()) }};
    const alatOptions = @json($optionsHtml);

    function addItemRow() {
        const container = document.getElementById('items-container');
        const div = document.createElement('div');
        div.className = 'item-row flex flex-col sm:flex-row sm:items-center gap-3 p-3.5 rounded-xl border border-slate-200 bg-slate-50/70';
        div.innerHTML = `
            <div class="flex-1 min-w-0">
                <select name="items[${itemIndex}][id_alat]" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                    <option value="">-- Pilih Alat IT --</option>
                    ${alatOptions}
                </select>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <label class="text-xs text-slate-600">Qty</label>
                <input type="number" name="items[${itemIndex}][jumlah]" value="1" min="1" required class="w-20 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-center text-sm font-medium focus:border-indigo-500 focus:outline-none">
                <button type="button" onclick="removeRow(this)" class="rounded-lg p-2 text-rose-600 hover:bg-rose-100 cursor-pointer" title="Hapus baris">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
            </div>
        `;
        container.appendChild(div);
        itemIndex++;
    }

    function removeRow(btn) {
        const rows = document.querySelectorAll('#items-container .item-row');
        if (rows.length <= 1) {
            return;
        }
        btn.closest('.item-row').remove();
    }
</script>
@endpush
@endsection

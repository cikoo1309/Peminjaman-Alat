@extends('layouts.app')

@section('title', 'Memantau Pengembalian')
@section('header', 'Memantau Pengembalian & Verifikasi Kode')

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('petugas.pengembalian.index', ['tab' => 'aktif', 'q' => $search]) }}"
               class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold {{ $tab === 'aktif' && ! $filterTerlambat ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Sedang Dipinjam &amp; Verifikasi
                @if ($jumlahMenungguKode > 0)
                    <span class="rounded-full bg-violet-500 text-white px-1.5 py-0.5 text-[10px]">{{ $jumlahMenungguKode }}</span>
                @endif
            </a>
            <a href="{{ route('petugas.pengembalian.index', ['tab' => 'aktif', 'terlambat' => 1, 'q' => $search]) }}"
               class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold {{ $tab === 'aktif' && $filterTerlambat ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' }}">
                Terlambat ({{ $jumlahTerlambat }})
            </a>
            <a href="{{ route('petugas.pengembalian.index', ['tab' => 'riwayat', 'q' => $search]) }}"
               class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold {{ $tab === 'riwayat' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Riwayat Pengembalian
            </a>
        </div>

        <form method="GET" action="{{ route('petugas.pengembalian.index') }}" class="flex gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari peminjam / kode..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:outline-none">
            <button type="submit" class="rounded-lg bg-slate-900 px-3.5 py-1.5 text-sm font-medium text-white hover:bg-slate-800 cursor-pointer">Cari</button>
        </form>
    </div>

    @if ($tab === 'aktif')
        <div class="space-y-4">
            @forelse ($aktifList as $p)
                @php
                    $terlambat = $p->isTerlambat();
                @endphp
                <div class="bg-white rounded-xl border {{ $terlambat ? 'border-rose-300 ring-1 ring-rose-200' : 'border-slate-200' }} p-5 shadow-xs space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-semibold bg-slate-100 text-slate-700 px-2 py-0.5 rounded">{{ $p->kode_transaksi }}</span>
                                <x-status-badge :status="$p->status" />
                                @if ($terlambat)
                                    <span class="inline-flex items-center rounded-full bg-rose-600 px-2.5 py-0.5 text-[11px] font-semibold text-white">
                                        Terlambat {{ $p->hariTerlambatSaatIni() }} hari · Est. Rp {{ number_format($p->estimasiDendaSaatIni(), 0, ',', '.') }}
                                    </span>
                                @endif
                            </div>
                            <h3 class="mt-2 text-base font-semibold text-slate-900">{{ $p->peminjam->nama }} <span class="text-sm font-normal text-slate-500">· {{ $p->peminjam->kelas_unit }}</span></h3>
                            <p class="text-xs text-slate-500">Jatuh tempo: <strong class="{{ $terlambat ? 'text-rose-600' : 'text-slate-800' }}">{{ $p->tgl_rencana_kembali->format('d/m/Y') }}</strong></p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($p->detail as $d)
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-xs text-slate-700">{{ $d->alat->nama_alat }} × {{ $d->jumlah }}</span>
                                @endforeach
                            </div>
                        </div>

                        @if ($p->kode_kembali)
                            <x-otp-code-display :code="$p->kode_kembali" label="Kode Pengembalian (Berikan ke Peminjam)" :copyable="true" tone="violet" />
                        @endif
                    </div>

                    @if (! $p->kode_kembali)
                        <form method="POST" action="{{ route('petugas.pengembalian.kode', $p) }}" class="pt-3 border-t border-slate-100 grid sm:grid-cols-12 gap-3 items-end">
                            @csrf
                            <div class="sm:col-span-3">
                                <label class="block text-xs font-medium text-slate-600 mb-1">Kondisi Fisik Saat Kembali</label>
                                <select name="kondisi_kembali" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-violet-500 focus:outline-none">
                                    @foreach ($kondisiList as $k)
                                        <option value="{{ $k->value }}">{{ $k->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-5">
                                <label class="block text-xs font-medium text-slate-600 mb-1">Catatan Verifikasi (Opsional)</label>
                                <input type="text" name="catatan" placeholder="Contoh: Semua unit lengkap & berfungsi" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-violet-500 focus:outline-none">
                            </div>
                            <div class="sm:col-span-4">
                                <button type="submit" class="w-full rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-700 cursor-pointer">
                                    Verifikasi &amp; Terbitkan 6 Kode Kembali
                                </button>
                            </div>
                        </form>
                    @else
                        <p class="text-xs text-violet-700 bg-violet-50 border border-violet-200 rounded-lg px-3 py-2">
                            Menunggu peminjam memasukkan 6 kode unik pengembalian di atas (kondisi verifikasi: <strong>{{ $p->kondisi_kembali_petugas?->label() }}</strong>).
                        </p>
                    @endif
                </div>
            @empty
                <div class="bg-white rounded-xl border border-slate-200 p-12 text-center text-slate-500">
                    Tidak ada peminjaman aktif sesuai filter.
                </div>
            @endforelse
        </div>
        <div>{{ $aktifList->links() }}</div>
    @else
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Transaksi</th>
                            <th class="px-5 py-3">Peminjam</th>
                            <th class="px-5 py-3">Daftar Alat</th>
                            <th class="px-5 py-3">Tgl Kembali</th>
                            <th class="px-5 py-3">Kondisi</th>
                            <th class="px-5 py-3 text-right">Terlambat</th>
                            <th class="px-5 py-3 text-right">Denda</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($riwayatList as $r)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-900">{{ $r->peminjaman->kode_transaksi }}</td>
                                <td class="px-5 py-3.5">{{ $r->peminjaman->peminjam->nama }}</td>
                                <td class="px-5 py-3.5 text-xs text-slate-600">
                                    {{ $r->peminjaman->detail->map(fn ($d) => $d->alat->nama_alat.' ('.$d->jumlah.')')->join(', ') }}
                                </td>
                                <td class="px-5 py-3.5 text-xs">{{ $r->tgl_kembali->format('d/m/Y') }}</td>
                                <td class="px-5 py-3.5"><x-kondisi-badge :kondisi="$r->kondisi_kembali" /></td>
                                <td class="px-5 py-3.5 text-right text-xs">{{ $r->hari_terlambat }} hari</td>
                                <td class="px-5 py-3.5 text-right font-semibold {{ $r->denda > 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                                    Rp {{ number_format((float) $r->denda, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada riwayat pengembalian.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($riwayatList->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">{{ $riwayatList->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection

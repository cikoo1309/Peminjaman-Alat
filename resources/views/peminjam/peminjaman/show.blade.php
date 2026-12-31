@extends('layouts.app')

@section('title', 'Detail '.$peminjaman->kode_transaksi)
@section('header', 'Detail Peminjaman & Redeem 6 Kode Unik')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('peminjam.peminjaman.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
            ← Kembali ke Peminjaman Saya
        </a>
        <div class="flex items-center gap-2">
            <span class="font-mono text-sm font-semibold text-slate-700">{{ $peminjaman->kode_transaksi }}</span>
            <x-status-badge :status="$peminjaman->status" />
        </div>
    </div>

    {{-- Progress steps --}}
    @php
        $stepIndex = match ($peminjaman->status->value) {
            'diajukan' => 1,
            'disetujui' => 2,
            'dipinjam' => 3,
            'menunggu_kembali' => 4,
            'dikembalikan' => 5,
            default => 0,
        };
        $steps = [
            1 => 'Diajukan',
            2 => 'Redeem Pinjam',
            3 => 'Sedang Dipinjam',
            4 => 'Redeem Kembali',
            5 => 'Selesai',
        ];
    @endphp
    @if ($stepIndex > 0)
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs overflow-x-auto">
            <div class="flex items-center justify-between min-w-[520px] gap-2">
                @foreach ($steps as $num => $label)
                    <div class="flex items-center gap-2 flex-1">
                        <div class="h-8 w-8 rounded-full flex items-center justify-center text-xs font-bold shrink-0 {{ $stepIndex >= $num ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-400' }}">
                            {{ $stepIndex > $num ? '✓' : $num }}
                        </div>
                        <span class="text-xs font-medium {{ $stepIndex >= $num ? 'text-slate-900' : 'text-slate-400' }}">{{ $label }}</span>
                        @if ($num < 5)
                            <div class="flex-1 h-0.5 {{ $stepIndex > $num ? 'bg-indigo-600' : 'bg-slate-200' }}"></div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid lg:grid-cols-12 gap-6">
        {{-- Kolom kiri: 6 kode unik peminjaman & pengembalian --}}
        <div class="lg:col-span-7 space-y-5">
            {{-- Bagian 1: 6 Kode Unik Peminjaman --}}
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">1. Kode Unik Peminjaman (6 Karakter)</h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            @if ($peminjaman->status->value === 'diajukan')
                                Menunggu petugas menyetujui pengajuan Anda. 6 kotak kode akan aktif setelah disetujui.
                            @elseif ($peminjaman->status->value === 'disetujui')
                                Petugas telah menyetujui! Minta 6 kode unik di laman petugas lalu masukkan di bawah ini.
                            @elseif ($peminjaman->status->value === 'ditolak')
                                Pengajuan ditolak petugas.
                            @else
                                Kode peminjaman telah berhasil ditukarkan pada {{ $peminjaman->redeemed_pinjam_at?->format('d/m/Y H:i') }}.
                            @endif
                        </p>
                    </div>
                </div>

                @if ($peminjaman->status->value === 'diajukan')
                    <x-otp-code-input name="kode_pinjam_preview" :disabled="true" />
                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                        <span class="text-xs text-amber-700 font-medium">Status: Menunggu persetujuan petugas</span>
                        <form method="POST" action="{{ route('peminjam.peminjaman.destroy', $peminjaman) }}" onsubmit="return confirm('Batalkan pengajuan ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                Batalkan Pengajuan
                            </button>
                        </form>
                    </div>
                @elseif ($peminjaman->status->value === 'disetujui')
                    <form method="POST" action="{{ route('peminjam.peminjaman.redeem-pinjam', $peminjaman) }}" class="space-y-4">
                        @csrf
                        <x-otp-code-input name="kode_pinjam" tone="indigo" />
                        <p class="text-xs text-slate-500">Tips: Anda dapat langsung mengetik atau menempel (paste) 6 karakter kode sekaligus.</p>
                        <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 transition-colors cursor-pointer">
                            Redeem Kode &amp; Ambil Alat
                        </button>
                    </form>
                @elseif ($peminjaman->status->value === 'ditolak')
                    <div class="rounded-lg bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">
                        <p class="font-semibold">Alasan Penolakan:</p>
                        <p class="mt-1">{{ $peminjaman->alasan_tolak ?: 'Tidak ada keterangan tambahan.' }}</p>
                    </div>
                @else
                    <x-otp-code-display :code="$peminjaman->kode_pinjam" label="Terverifikasi" tone="emerald" />
                @endif
            </div>

            {{-- Bagian 2: 6 Kode Unik Pengembalian --}}
            @if (in_array($peminjaman->status->value, ['dipinjam', 'menunggu_kembali', 'dikembalikan'], true))
                <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs space-y-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">2. Kode Unik Pengembalian (6 Karakter)</h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            @if ($peminjaman->status->value === 'dipinjam')
                                Klik tombol ajukan pengembalian saat Anda siap menyerahkan semua alat ke petugas.
                            @elseif ($peminjaman->status->value === 'menunggu_kembali' && ! $peminjaman->kode_kembali)
                                Permintaan pengembalian tercatat! Serahkan fisik alat kepada petugas agar petugas menerbitkan 6 kode unik pengembalian.
                            @elseif ($peminjaman->status->value === 'menunggu_kembali' && $peminjaman->kode_kembali)
                                Petugas sudah memeriksa alat dan menerbitkan kode pengembalian! Masukkan 6 kode tersebut untuk menyelesaikan transaksi.
                            @else
                                Pengembalian telah selesai pada {{ $peminjaman->pengembalian?->tgl_kembali?->format('d/m/Y') }}.
                            @endif
                        </p>
                    </div>

                    @if ($peminjaman->isTerlambat())
                        <div class="rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-800">
                            <strong>Perhatian:</strong> Peminjaman terlambat <strong>{{ $peminjaman->hariTerlambatSaatIni() }} hari</strong>.
                            Estimasi denda saat ini: <strong>Rp {{ number_format($peminjaman->estimasiDendaSaatIni(), 0, ',', '.') }}</strong>.
                        </div>
                    @endif

                    @if ($peminjaman->status->value === 'dipinjam')
                        <form method="POST" action="{{ route('peminjam.peminjaman.ajukan-kembali', $peminjaman) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-violet-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-violet-700 transition-colors cursor-pointer">
                                Ajukan Pengembalian Alat
                            </button>
                        </form>
                    @elseif ($peminjaman->status->value === 'menunggu_kembali' && ! $peminjaman->kode_kembali)
                        <x-otp-code-input name="kode_kembali_waiting" :disabled="true" tone="violet" />
                        <p class="text-xs text-violet-700 font-medium">Menunggu verifikasi fisik &amp; kode unik dari petugas...</p>
                    @elseif ($peminjaman->status->value === 'menunggu_kembali' && $peminjaman->kode_kembali)
                        <form method="POST" action="{{ route('peminjam.peminjaman.redeem-kembali', $peminjaman) }}" class="space-y-4">
                            @csrf
                            <x-otp-code-input name="kode_kembali" tone="violet" />
                            <button type="submit" class="rounded-lg bg-violet-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-violet-700 transition-colors cursor-pointer">
                                Redeem Kode &amp; Selesaikan Pengembalian
                            </button>
                        </form>
                    @elseif ($peminjaman->pengembalian)
                        <x-otp-code-display :code="$peminjaman->kode_kembali" label="Kode Pengembalian Terverifikasi" tone="emerald" />
                        <div class="grid sm:grid-cols-3 gap-3 pt-3 border-t border-slate-100 text-xs">
                            <div class="rounded-lg bg-slate-50 p-3">
                                <p class="text-slate-500">Kondisi Kembali</p>
                                <p class="font-semibold text-slate-900 mt-0.5">{{ $peminjaman->pengembalian->kondisi_kembali->label() }}</p>
                            </div>
                            <div class="rounded-lg bg-slate-50 p-3">
                                <p class="text-slate-500">Hari Terlambat</p>
                                <p class="font-semibold text-slate-900 mt-0.5">{{ $peminjaman->pengembalian->hari_terlambat }} hari</p>
                            </div>
                            <div class="rounded-lg bg-slate-50 p-3">
                                <p class="text-slate-500">Total Denda</p>
                                <p class="font-semibold {{ $peminjaman->pengembalian->denda > 0 ? 'text-rose-600' : 'text-emerald-700' }} mt-0.5">
                                    Rp {{ number_format((float) $peminjaman->pengembalian->denda, 0, ',', '.') }}
                                </p>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        {{-- Kolom kanan: rincian alat & info transaksi --}}
        <div class="lg:col-span-5 space-y-5">
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-4">
                <h3 class="text-sm font-semibold text-slate-900">Informasi Peminjaman</h3>
                <dl class="space-y-2.5 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">Tanggal Pinjam</dt>
                        <dd class="font-medium text-slate-900">{{ $peminjaman->tgl_pinjam->format('d/m/Y') }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">Rencana Kembali</dt>
                        <dd class="font-medium text-slate-900">{{ $peminjaman->tgl_rencana_kembali->format('d/m/Y') }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">Petugas</dt>
                        <dd class="font-medium text-slate-900">{{ $peminjaman->petugas?->nama ?? 'Belum diproses' }}</dd>
                    </div>
                    @if ($peminjaman->keperluan)
                        <div class="pt-2 border-t border-slate-100">
                            <dt class="text-xs text-slate-500 mb-1">Keperluan</dt>
                            <dd class="text-sm text-slate-700">{{ $peminjaman->keperluan }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-3">
                <h3 class="text-sm font-semibold text-slate-900">Daftar Barang ({{ $peminjaman->detail->count() }} Jenis · {{ $peminjaman->totalUnit() }} Unit)</h3>
                <ul class="divide-y divide-slate-100">
                    @foreach ($peminjaman->detail as $detail)
                        <li class="py-2.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-slate-900 truncate">{{ $detail->alat->nama_alat }}</p>
                                <p class="text-xs text-slate-500 font-mono">{{ $detail->alat->kode_alat }} · {{ $detail->alat->kategori->nama_kategori }}</p>
                            </div>
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 shrink-0">
                                {{ $detail->jumlah }} unit
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

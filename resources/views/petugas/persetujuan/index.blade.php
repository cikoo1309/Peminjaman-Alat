@extends('layouts.app')

@section('title', 'Persetujuan & Kode Peminjaman')
@section('header', 'Persetujuan Peminjaman & 6 Kode Unik')

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex flex-wrap gap-2">
            @php
                $tabs = [
                    'diajukan' => ['label' => 'Diajukan', 'count' => $counts['diajukan']],
                    'disetujui' => ['label' => 'Kode Unik Aktif', 'count' => $counts['disetujui']],
                    'ditolak' => ['label' => 'Ditolak', 'count' => $counts['ditolak']],
                    'semua' => ['label' => 'Semua', 'count' => null],
                ];
            @endphp
            @foreach ($tabs as $key => $info)
                <a href="{{ route('petugas.persetujuan.index', ['tab' => $key, 'q' => $search]) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold transition-colors {{ $tab === $key ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    {{ $info['label'] }}
                    @if ($info['count'] !== null)
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $tab === $key ? 'bg-white/20 text-white' : 'bg-white text-slate-600' }}">{{ $info['count'] }}</span>
                    @endif
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('petugas.persetujuan.index') }}" class="flex gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama / kode..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:outline-none">
            <button type="submit" class="rounded-lg bg-slate-900 px-3.5 py-1.5 text-sm font-medium text-white hover:bg-slate-800 cursor-pointer">Cari</button>
        </form>
    </div>

    <div class="space-y-4">
        @forelse ($peminjaman as $p)
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-semibold text-slate-700 bg-slate-100 px-2 py-0.5 rounded">{{ $p->kode_transaksi }}</span>
                            <x-status-badge :status="$p->status" />
                        </div>
                        <h3 class="mt-2 text-base font-semibold text-slate-900">
                            {{ $p->peminjam->nama }}
                            <span class="text-sm font-normal text-slate-500">· {{ $p->peminjam->kelas_unit ?: 'Peminjam' }}</span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Jadwal: <strong>{{ $p->tgl_pinjam->format('d/m/Y') }}</strong> s.d. <strong>{{ $p->tgl_rencana_kembali->format('d/m/Y') }}</strong>
                            @if ($p->keperluan) · {{ $p->keperluan }} @endif
                        </p>
                    </div>

                    @if ($p->kode_pinjam)
                        <x-otp-code-display :code="$p->kode_pinjam" label="Berikan Kode ke Peminjam" :copyable="true" :tone="$p->status->value === 'disetujui' ? 'indigo' : 'emerald'" />
                    @endif
                </div>

                {{-- Rincian lengkap seluruh alat dalam 1 pengajuan --}}
                <div class="rounded-lg border border-slate-200 overflow-hidden">
                    <table class="min-w-full divide-y divide-slate-100 text-xs">
                        <thead class="bg-slate-50 text-left font-semibold text-slate-500 uppercase tracking-wider">
                            <tr>
                                <th class="px-3.5 py-2">Kode</th>
                                <th class="px-3.5 py-2">Nama Alat</th>
                                <th class="px-3.5 py-2">Kategori</th>
                                <th class="px-3.5 py-2 text-right">Diminta</th>
                                <th class="px-3.5 py-2 text-right">Stok Saat Ini</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($p->detail as $detail)
                                @php
                                    $kurang = $p->status->value === 'diajukan' && $detail->alat->stok < $detail->jumlah;
                                @endphp
                                <tr class="{{ $kurang ? 'bg-rose-50' : '' }}">
                                    <td class="px-3.5 py-2 font-mono text-slate-600">{{ $detail->alat->kode_alat }}</td>
                                    <td class="px-3.5 py-2 font-medium text-slate-900">{{ $detail->alat->nama_alat }}</td>
                                    <td class="px-3.5 py-2 text-slate-600">{{ $detail->alat->kategori->nama_kategori }}</td>
                                    <td class="px-3.5 py-2 text-right font-semibold text-slate-900">{{ $detail->jumlah }}</td>
                                    <td class="px-3.5 py-2 text-right font-semibold {{ $kurang ? 'text-rose-600' : 'text-emerald-700' }}">{{ $detail->alat->stok }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($p->status->value === 'diajukan')
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-slate-100">
                        <form method="POST" action="{{ route('petugas.persetujuan.setujui', $p) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition-colors cursor-pointer">
                                ✓ Setujui &amp; Terbitkan 6 Kode Unik
                            </button>
                        </form>

                        <form method="POST" action="{{ route('petugas.persetujuan.tolak', $p) }}" class="flex flex-1 sm:max-w-md gap-2">
                            @csrf
                            <input type="text" name="alasan_tolak" required placeholder="Alasan penolakan jika ditolak..."
                                   class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-rose-500 focus:outline-none">
                            <button type="submit" class="rounded-lg border border-rose-300 bg-rose-50 px-3.5 py-1.5 text-sm font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer shrink-0">
                                Tolak
                            </button>
                        </form>
                    </div>
                @elseif ($p->status->value === 'ditolak' && $p->alasan_tolak)
                    <p class="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
                        <strong>Alasan penolakan:</strong> {{ $p->alasan_tolak }}
                    </p>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-12 text-center text-slate-500">
                Tidak ada data pengajuan pada tab ini.
            </div>
        @endforelse
    </div>

    <div>{{ $peminjaman->links() }}</div>
</div>
@endsection

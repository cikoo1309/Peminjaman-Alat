@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="min-h-screen grid lg:grid-cols-12">
    {{-- Panel kiri: identitas DwiGear --}}
    <div class="hidden lg:flex lg:col-span-6 xl:col-span-7 flex-col justify-between bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 p-12 relative overflow-hidden">
        <div class="absolute -top-24 -right-24 h-80 w-80 rounded-full bg-indigo-500/20 blur-3xl"></div>
        <div class="absolute bottom-0 left-0 h-72 w-72 rounded-full bg-sky-500/10 blur-3xl"></div>

        <div class="relative flex items-center gap-3">
            <div class="h-11 w-11 rounded-xl bg-indigo-500 flex items-center justify-center text-white shadow-lg shadow-indigo-500/30">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25" />
                </svg>
            </div>
            <div>
                <p class="text-lg font-semibold text-white leading-tight">{{ config('dwigear.app_name') }}</p>
                <p class="text-xs text-indigo-200">{{ config('dwigear.school_name') }}</p>
            </div>
        </div>

        <div class="relative max-w-lg space-y-6">
            <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-indigo-100 ring-1 ring-inset ring-white/15">
                Sistem Inventaris & Verifikasi 6 Kode Unik
            </div>
            <h1 class="text-4xl font-semibold tracking-tight text-white leading-tight">
                Peminjaman Alat IT Laboratorium Lebih Aman & Terlacak.
            </h1>
            <p class="text-slate-300 leading-relaxed">
                Ajukan beberapa perangkat sekaligus (PC, Monitor, Keyboard, Mouse, Headset) dalam satu transaksi. Setiap serah terima dan pengembalian diverifikasi dengan <span class="text-white font-semibold">6 karakter kode unik</span> dari petugas.
            </p>
            <div class="grid grid-cols-3 gap-4 pt-4 border-t border-white/10">
                <div>
                    <p class="text-2xl font-semibold text-white">3 Role</p>
                    <p class="text-xs text-slate-400">Admin, Petugas, Peminjam</p>
                </div>
                <div>
                    <p class="text-2xl font-semibold text-white">6 Kode</p>
                    <p class="text-xs text-slate-400">Redeem Pinjam & Kembali</p>
                </div>
                <div>
                    <p class="text-2xl font-semibold text-white">Multi-Alat</p>
                    <p class="text-xs text-slate-400">Satu Pengajuan Campur</p>
                </div>
            </div>
        </div>

        <p class="relative text-xs text-slate-400">
            UKK RPL 2025/2026 &middot; Kode Soal KM25.4.1.1 &middot; {{ config('dwigear.school_name') }}
        </p>
    </div>

    {{-- Panel kanan: Form Login --}}
    <div class="lg:col-span-6 xl:col-span-5 flex items-center justify-center bg-slate-50 px-6 py-12 text-slate-900">
        <div class="w-full max-w-md space-y-6">
            <div class="lg:hidden flex items-center gap-3 mb-4">
                <div class="h-10 w-10 rounded-xl bg-indigo-600 flex items-center justify-center text-white">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25" /></svg>
                </div>
                <div>
                    <p class="text-base font-semibold text-slate-900">{{ config('dwigear.app_name') }}</p>
                    <p class="text-xs text-slate-500">{{ config('dwigear.school_name') }}</p>
                </div>
            </div>

            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-slate-900">Masuk ke Akun Anda</h2>
                <p class="mt-1 text-sm text-slate-600">Gunakan username dan password yang diberikan Administrator.</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
                <x-alert-flash />

                <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="username" class="block text-sm font-medium text-slate-700 mb-1.5">Username</label>
                        <input id="username"
                               name="username"
                               type="text"
                               value="{{ old('username') }}"
                               required
                               autofocus
                               autocomplete="username"
                               placeholder="Masukkan username"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700 mb-1.5">Password</label>
                        <input id="password"
                               name="password"
                               type="password"
                               required
                               autocomplete="current-password"
                               placeholder="Masukkan password"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                            <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            Ingat saya
                        </label>
                    </div>

                    <button type="submit"
                            class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors cursor-pointer">
                        Masuk ke DwiGear
                    </button>
                </form>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-4 text-xs text-slate-600">
                <p class="font-semibold text-slate-800 mb-2">Akun Demo Pengujian UKK (password: <code class="font-mono bg-slate-100 px-1 py-0.5 rounded">password</code>)</p>
                <div class="grid grid-cols-3 gap-2">
                    <div class="rounded-lg bg-slate-50 px-2.5 py-2">
                        <p class="font-semibold text-slate-800">Admin</p>
                        <p class="font-mono text-indigo-600">admin</p>
                    </div>
                    <div class="rounded-lg bg-slate-50 px-2.5 py-2">
                        <p class="font-semibold text-slate-800">Petugas</p>
                        <p class="font-mono text-indigo-600">petugas</p>
                    </div>
                    <div class="rounded-lg bg-slate-50 px-2.5 py-2">
                        <p class="font-semibold text-slate-800">Peminjam</p>
                        <p class="font-mono text-indigo-600">budi / siti</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

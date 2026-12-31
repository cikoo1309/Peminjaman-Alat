@extends('layouts.app')

@section('title', 'Akses Ditolak')
@section('header', '403 — Akses Ditolak')

@section('content')
<div class="max-w-lg mx-auto my-12 bg-white rounded-2xl border border-slate-200 p-8 text-center shadow-xs">
    <div class="mx-auto h-14 w-14 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center mb-4">
        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" /></svg>
    </div>
    <h2 class="text-xl font-semibold text-slate-900">Akses Tidak Diizinkan</h2>
    <p class="mt-2 text-sm text-slate-600">{{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman ini.' }}</p>
    <div class="mt-6">
        <a href="{{ route('home') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 transition-colors">
            Kembali ke Dashboard
        </a>
    </div>
</div>
@endsection

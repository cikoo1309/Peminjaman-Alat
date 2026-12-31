<?php

use App\Http\Controllers\Admin\AlatController as AdminAlatController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\KategoriController as AdminKategoriController;
use App\Http\Controllers\Admin\LogAktivitasController as AdminLogAktivitasController;
use App\Http\Controllers\Admin\PeminjamanController as AdminPeminjamanController;
use App\Http\Controllers\Admin\PengembalianController as AdminPengembalianController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Peminjam\AlatController as PeminjamAlatController;
use App\Http\Controllers\Peminjam\DashboardController as PeminjamDashboardController;
use App\Http\Controllers\Peminjam\KeranjangController as PeminjamKeranjangController;
use App\Http\Controllers\Peminjam\PeminjamanController as PeminjamPeminjamanController;
use App\Http\Controllers\Petugas\DashboardController as PetugasDashboardController;
use App\Http\Controllers\Petugas\LaporanController as PetugasLaporanController;
use App\Http\Controllers\Petugas\PengembalianController as PetugasPengembalianController;
use App\Http\Controllers\Petugas\PersetujuanController as PetugasPersetujuanController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        /** @var User $user */
        $user = Auth::user();

        return redirect()->route($user->role->dashboardRoute());
    }

    return redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login')->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Panel Admin
|--------------------------------------------------------------------------
*/
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'prevent.back', 'role:admin'])
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::resource('users', AdminUserController::class)->except(['show']);
        Route::resource('kategori', AdminKategoriController::class)->except(['show']);
        Route::resource('alat', AdminAlatController::class)->except(['show']);
        Route::resource('peminjaman', AdminPeminjamanController::class);
        Route::resource('pengembalian', AdminPengembalianController::class)->except(['show']);
        Route::get('/log-aktivitas', [AdminLogAktivitasController::class, 'index'])->name('log-aktivitas.index');
    });

/*
|--------------------------------------------------------------------------
| Panel Petugas
|--------------------------------------------------------------------------
*/
Route::prefix('petugas')
    ->name('petugas.')
    ->middleware(['auth', 'prevent.back', 'role:petugas'])
    ->group(function () {
        Route::get('/dashboard', [PetugasDashboardController::class, 'index'])->name('dashboard');

        Route::get('/persetujuan', [PetugasPersetujuanController::class, 'index'])->name('persetujuan.index');
        Route::post('/persetujuan/{peminjaman}/setujui', [PetugasPersetujuanController::class, 'setujui'])->name('persetujuan.setujui');
        Route::post('/persetujuan/{peminjaman}/tolak', [PetugasPersetujuanController::class, 'tolak'])->name('persetujuan.tolak');

        Route::get('/pengembalian', [PetugasPengembalianController::class, 'index'])->name('pengembalian.index');
        Route::post('/pengembalian/{peminjaman}/kode', [PetugasPengembalianController::class, 'terbitkanKode'])->name('pengembalian.kode');

        Route::get('/laporan', [PetugasLaporanController::class, 'index'])->name('laporan.index');
    });

/*
|--------------------------------------------------------------------------
| Panel Peminjam
|--------------------------------------------------------------------------
*/
Route::prefix('peminjam')
    ->name('peminjam.')
    ->middleware(['auth', 'prevent.back', 'role:peminjam'])
    ->group(function () {
        Route::get('/dashboard', [PeminjamDashboardController::class, 'index'])->name('dashboard');

        Route::get('/alat', [PeminjamAlatController::class, 'index'])->name('alat.index');

        Route::post('/keranjang', [PeminjamKeranjangController::class, 'store'])->name('keranjang.store');
        Route::patch('/keranjang/{alat}', [PeminjamKeranjangController::class, 'update'])->name('keranjang.update');
        Route::delete('/keranjang/{alat}', [PeminjamKeranjangController::class, 'destroy'])->name('keranjang.destroy');
        Route::delete('/keranjang', [PeminjamKeranjangController::class, 'clear'])->name('keranjang.clear');

        Route::get('/peminjaman', [PeminjamPeminjamanController::class, 'index'])->name('peminjaman.index');
        Route::get('/peminjaman/ajukan', [PeminjamPeminjamanController::class, 'create'])->name('peminjaman.create');
        Route::post('/peminjaman', [PeminjamPeminjamanController::class, 'store'])->name('peminjaman.store');
        Route::get('/peminjaman/{peminjaman}', [PeminjamPeminjamanController::class, 'show'])->name('peminjaman.show');
        Route::delete('/peminjaman/{peminjaman}', [PeminjamPeminjamanController::class, 'destroy'])->name('peminjaman.destroy');
        Route::post('/peminjaman/{peminjaman}/redeem-pinjam', [PeminjamPeminjamanController::class, 'redeemPinjam'])->name('peminjaman.redeem-pinjam');
        Route::post('/peminjaman/{peminjaman}/ajukan-kembali', [PeminjamPeminjamanController::class, 'ajukanKembali'])->name('peminjaman.ajukan-kembali');
        Route::post('/peminjaman/{peminjaman}/redeem-kembali', [PeminjamPeminjamanController::class, 'redeemKembali'])->name('peminjaman.redeem-kembali');
    });

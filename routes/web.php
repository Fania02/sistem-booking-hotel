<?php

use App\Enums\Peran;
use App\Http\Controllers\KuitansiController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('beranda');

Route::middleware('guest')->group(function (): void {
    Route::view('masuk', 'auth.masuk')->name('login');
    Route::view('daftar', 'auth.daftar')->name('daftar');
});

/*
| Semua endpoint API ada di routes/api.php (lihat docs/API-ENDPOINTS.md).
| File ini hanya berisi halaman.
*/

/*
| Halaman tamu: hanya untuk tamu yang sudah login.
*/
Route::prefix('tamu')->name('tamu.')->middleware(['auth', 'peran:tamu'])->group(function (): void {
    Route::view('dashboard', 'tamu.dashboard')->name('dashboard');
    Route::view('profil', 'tamu.profil')->name('profil');
});

/*
| Halaman admin: hanya untuk petugas (admin & resepsionis). Datanya diambil lewat API v1
| (lihat routes/api.php dan docs/API-ENDPOINTS.md).
*/
Route::prefix('admin')->name('admin.')
    ->middleware(['auth', 'peran:'.implode(',', array_map(fn (Peran $p) => $p->value, Peran::staf()))])
    ->group(function (): void {
        Route::view('dashboard', 'admin.dashboard')->name('dashboard');
        Route::view('reservasi', 'admin.reservasi')->name('reservasi');
        Route::view('tamu', 'admin.tamu')->name('tamu');
        Route::view('pembayaran', 'admin.pembayaran')->name('pembayaran');
        Route::view('pembatalan', 'admin.pembatalan')->name('pembatalan');
    });

// Kelola akun & data master (kamar, tipe kamar, fasilitas): khusus admin (resepsionis tidak boleh)
Route::view('admin/pengguna', 'admin.pengguna')->middleware(['auth', 'peran:admin'])->name('admin.pengguna');
Route::view('admin/data-master', 'admin.data-master')->middleware(['auth', 'peran:admin'])->name('admin.data-master');

/*
| Kuitansi pembayaran yang sudah diterima: untuk tamu pemiliknya dan petugas.
| Halaman siap cetak; tamu bisa menyimpannya sebagai PDF lewat dialog cetak browser.
*/
Route::get('kuitansi/{pembayaran}', KuitansiController::class)->middleware('auth')->name('kuitansi');

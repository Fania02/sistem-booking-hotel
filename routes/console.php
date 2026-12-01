<?php

use App\Models\User;
use App\Services\ReservasiService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Membatalkan reservasi yang tidak dibayar sampai batas bayar.
| Hal yang sama juga dijalankan otomatis di setiap permintaan (middleware BatalkanReservasiKedaluwarsa),
| jadi perintah ini opsional: php artisan reservasi:batalkan-kedaluwarsa
*/
Artisan::command('reservasi:batalkan-kedaluwarsa', function (ReservasiService $service) {
    $jumlah = $service->batalkanYangLewatBatasBayar();
    $this->info("{$jumlah} reservasi dibatalkan karena lewat batas bayar.");
})->purpose('Batalkan reservasi yang tidak dibayar sampai batas bayar');

Schedule::command('reservasi:batalkan-kedaluwarsa')->everyFiveMinutes();

/*
| Mengisi data contoh hanya bila database masih kosong (dipakai jalankan.bat),
| supaya data yang sudah diubah saat mencoba aplikasi tidak tertimpa.
| Untuk mengulang data contoh dari awal: php artisan migrate:fresh --seed (atau reset-data.bat).
*/
Artisan::command('hotel:isi-data-awal', function () {
    if (User::query()->exists()) {
        $this->info('Data sudah ada, tidak diisi ulang.');

        return;
    }

    $this->call('db:seed', ['--force' => true]);
})->purpose('Isi data contoh bila database masih kosong');

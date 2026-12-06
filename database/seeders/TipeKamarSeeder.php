<?php

namespace Database\Seeders;

use App\Models\TipeKamar;
use Illuminate\Database\Seeder;

class TipeKamarSeeder extends Seeder
{
    /**
     * Data contoh tipe kamar beserta rinciannya. Sesuaikan dengan kesepakatan kelompok.
     */
    public function run(): void
    {
        $daftarTipe = [
            ['nama_tipe' => 'Standard', 'harga_per_malam' => 350000, 'kapasitas' => 2, 'luas_m2' => 20, 'jenis_kasur' => '1 Double', 'pemandangan' => 'Kota', 'deskripsi' => 'Kamar nyaman dengan satu tempat tidur double, AC, dan TV.'],
            ['nama_tipe' => 'Deluxe', 'harga_per_malam' => 550000, 'kapasitas' => 2, 'luas_m2' => 28, 'jenis_kasur' => '1 King', 'pemandangan' => 'Kota', 'deskripsi' => 'Kamar lebih luas dengan balkon dan pemandangan kota.'],
            ['nama_tipe' => 'Family', 'harga_per_malam' => 750000, 'kapasitas' => 4, 'luas_m2' => 36, 'jenis_kasur' => '2 Queen', 'pemandangan' => 'Taman', 'deskripsi' => 'Dua tempat tidur untuk keluarga, dilengkapi ruang duduk.'],
            ['nama_tipe' => 'Suite', 'harga_per_malam' => 950000, 'kapasitas' => 4, 'luas_m2' => 48, 'jenis_kasur' => '1 King + sofa bed', 'pemandangan' => 'Kota', 'deskripsi' => 'Suite dengan ruang tamu terpisah dan bathtub.'],
        ];

        foreach ($daftarTipe as $tipe) {
            TipeKamar::query()->updateOrCreate(
                ['nama_tipe' => $tipe['nama_tipe']],
                $tipe,
            );
        }
    }
}

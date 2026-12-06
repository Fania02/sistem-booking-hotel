<?php

namespace Database\Seeders;

use App\Enums\KategoriFasilitas;
use App\Models\Fasilitas;
use App\Models\TipeKamar;
use Illuminate\Database\Seeder;

class FasilitasSeeder extends Seeder
{
    /**
     * Mengisi daftar fasilitas per kategori lalu menghubungkannya ke setiap tipe kamar
     * beserta keterangan porsinya. Semua isi di sini adalah data contoh.
     */
    public function run(): void
    {
        $daftarFasilitas = [
            KategoriFasilitas::Umum->value => ['Kolam renang', 'Gym', 'Restoran', 'Parkir'],
            KategoriFasilitas::Kamar->value => ['Wi-Fi', 'AC', 'TV', 'Balkon', 'Bathtub', 'Ruang duduk', 'Kulkas mini'],
            KategoriFasilitas::Makanan->value => ['Sarapan', 'Welcome drink', 'Dessert malam'],
            KategoriFasilitas::Layanan->value => ['Spa', 'Late check-out'],
        ];

        foreach ($daftarFasilitas as $kategori => $namaFasilitas) {
            foreach ($namaFasilitas as $nama) {
                Fasilitas::query()->updateOrCreate(['nama' => $nama], ['kategori' => $kategori]);
            }
        }

        // nama fasilitas => keterangan (null bila tanpa keterangan)
        $fasilitasPerTipe = [
            'Standard' => [
                'Wi-Fi' => null, 'AC' => null, 'TV' => null,
            ],
            'Deluxe' => [
                'Wi-Fi' => null, 'AC' => null, 'TV' => null, 'Balkon' => null,
                'Sarapan' => '2 orang', 'Welcome drink' => '2 orang', 'Dessert malam' => '1 porsi',
            ],
            'Family' => [
                'Wi-Fi' => null, 'AC' => null, 'TV' => null, 'Ruang duduk' => null,
                'Sarapan' => '4 orang', 'Welcome drink' => '4 orang',
            ],
            'Suite' => [
                'Wi-Fi' => null, 'AC' => null, 'TV' => null, 'Bathtub' => null, 'Ruang duduk' => null, 'Kulkas mini' => null,
                'Sarapan' => '2 orang', 'Welcome drink' => '2 orang', 'Dessert malam' => '2 porsi',
                'Spa' => '1x per menginap', 'Late check-out' => 'sampai 14.00',
            ],
        ];

        $idPerNama = Fasilitas::query()->pluck('id', 'nama');

        foreach ($fasilitasPerTipe as $namaTipe => $fasilitas) {
            $tipe = TipeKamar::query()->where('nama_tipe', $namaTipe)->first();

            if ($tipe === null) {
                continue;
            }

            $tipe->fasilitas()->sync(
                collect($fasilitas)
                    ->mapWithKeys(fn (?string $keterangan, string $nama) => [$idPerNama[$nama] => ['keterangan' => $keterangan]])
                    ->all(),
            );
        }
    }
}

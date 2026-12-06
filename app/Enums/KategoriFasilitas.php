<?php

namespace App\Enums;

/**
 * Pengelompokan fasilitas.
 *
 * umum    : berlaku untuk semua tamu (kolam renang, gym), tidak dipasang ke tipe kamar.
 * kamar   : ada di dalam kamar (AC, TV, balkon).
 * makanan : makanan/minuman yang termasuk harga (sarapan, dessert), porsinya di "keterangan".
 * layanan : keistimewaan tambahan (late check-out, akses spa).
 */
enum KategoriFasilitas: string
{
    case Umum = 'umum';
    case Kamar = 'kamar';
    case Makanan = 'makanan';
    case Layanan = 'layanan';

    public function label(): string
    {
        return match ($this) {
            self::Umum => 'Fasilitas hotel',
            self::Kamar => 'Fasilitas kamar',
            self::Makanan => 'Termasuk makanan',
            self::Layanan => 'Layanan',
        };
    }

    /**
     * Kategori yang boleh dipasang ke tipe kamar, sesuai urutan tampil.
     *
     * @return list<self>
     */
    public static function perTipeKamar(): array
    {
        return [self::Kamar, self::Makanan, self::Layanan];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function opsi(): array
    {
        return array_map(fn (self $k) => ['value' => $k->value, 'label' => $k->label()], self::cases());
    }
}

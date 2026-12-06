<?php

namespace App\Http\Resources;

use App\Enums\KategoriFasilitas;
use App\Models\Fasilitas;
use App\Models\TipeKamar;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TipeKamar */
class TipeKamarResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama_tipe' => $this->nama_tipe,
            'harga_per_malam' => (float) $this->harga_per_malam,
            'kapasitas' => $this->kapasitas,
            'luas_m2' => $this->luas_m2,
            'jenis_kasur' => $this->jenis_kasur,
            'pemandangan' => $this->pemandangan,
            'deskripsi' => $this->deskripsi,
            'fasilitas' => FasilitasResource::collection($this->whenLoaded('fasilitas')),
            'fasilitas_per_kategori' => $this->whenLoaded('fasilitas', fn () => $this->kelompokkanFasilitas()),
        ];
    }

    /**
     * Fasilitas dikelompokkan untuk ditampilkan di kartu kamar:
     * { kamar: [...], makanan: [...], layanan: [...] }, tiap item punya "teks" siap tampil.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    private function kelompokkanFasilitas(): array
    {
        $hasil = [];

        foreach (KategoriFasilitas::perTipeKamar() as $kategori) {
            $hasil[$kategori->value] = $this->fasilitas
                ->filter(fn (Fasilitas $f) => $f->kategori === $kategori)
                ->map(function (Fasilitas $f): array {
                    $keterangan = $f->pivot?->keterangan;

                    return [
                        'id' => $f->id,
                        'nama' => $f->nama,
                        'keterangan' => $keterangan,
                        'teks' => $keterangan ? "{$f->nama} ({$keterangan})" : $f->nama,
                    ];
                })
                ->values()
                ->all();
        }

        return $hasil;
    }
}

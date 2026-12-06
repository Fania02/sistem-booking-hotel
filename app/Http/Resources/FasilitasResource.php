<?php

namespace App\Http\Resources;

use App\Models\Fasilitas;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Fasilitas */
class FasilitasResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'kategori' => $this->kategori ? ['value' => $this->kategori->value, 'label' => $this->kategori->label()] : null,
            // Hanya ada bila dimuat lewat tipe kamar, mis. "2 orang".
            'keterangan' => $this->whenPivotLoaded('fasilitas_tipe_kamar', fn () => $this->pivot->keterangan),
            'jumlah_tipe_kamar' => $this->whenCounted('tipeKamar'),
        ];
    }
}

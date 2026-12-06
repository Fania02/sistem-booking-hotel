<?php

namespace App\Models;

use App\Enums\KategoriFasilitas;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['nama', 'kategori'])]
class Fasilitas extends Model
{
    protected $table = 'fasilitas';

    /**
     * Fasilitas baru tanpa kategori dianggap fasilitas kamar.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'kategori' => 'kamar',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kategori' => KategoriFasilitas::class,
        ];
    }

    public function tipeKamar(): BelongsToMany
    {
        return $this->belongsToMany(TipeKamar::class, 'fasilitas_tipe_kamar')->withPivot('keterangan')->withTimestamps();
    }
}

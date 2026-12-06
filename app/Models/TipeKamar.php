<?php

namespace App\Models;

use Database\Factories\TipeKamarFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['nama_tipe', 'harga_per_malam', 'kapasitas', 'luas_m2', 'jenis_kasur', 'pemandangan', 'deskripsi'])]
class TipeKamar extends Model
{
    /** @use HasFactory<TipeKamarFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'tipe_kamar';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga_per_malam' => 'decimal:2',
            'kapasitas' => 'integer',
            'luas_m2' => 'integer',
        ];
    }

    public function kamar(): HasMany
    {
        return $this->hasMany(Kamar::class);
    }

    /**
     * Fasilitas per tipe kamar; kolom pivot "keterangan" berisi porsi/jumlah, mis. "2 orang".
     */
    public function fasilitas(): BelongsToMany
    {
        return $this->belongsToMany(Fasilitas::class, 'fasilitas_tipe_kamar')->withPivot('keterangan')->withTimestamps();
    }
}

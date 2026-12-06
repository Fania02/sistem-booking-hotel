<?php

namespace App\Http\Requests;

use App\Enums\KategoriFasilitas;
use App\Models\Fasilitas;
use App\Models\TipeKamar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TipeKamarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var TipeKamar|null $tipe */
        $tipe = $this->route('tipe_kamar');

        return [
            'nama_tipe' => [
                'required', 'string', 'max:50',
                Rule::unique('tipe_kamar', 'nama_tipe')->ignore($tipe?->id)->whereNull('deleted_at'),
            ],
            'harga_per_malam' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:20'],
            'luas_m2' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'jenis_kasur' => ['nullable', 'string', 'max:50'],
            'pemandangan' => ['nullable', 'string', 'max:50'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],

            // Cara lama: daftar id saja (tanpa keterangan).
            'fasilitas_ids' => ['nullable', 'array'],
            'fasilitas_ids.*' => ['integer', 'distinct', 'exists:fasilitas,id'],

            // Cara baru: id + keterangan porsi, mis. [{"id": 4, "keterangan": "2 orang"}].
            'fasilitas' => ['nullable', 'array'],
            'fasilitas.*.id' => ['required', 'integer', 'distinct', 'exists:fasilitas,id'],
            'fasilitas.*.keterangan' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * Fasilitas hotel (kategori umum) berlaku untuk semua tamu, jadi tidak dipasang ke tipe kamar.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $ids = collect((array) $this->input('fasilitas_ids', []))
                    ->merge(collect((array) $this->input('fasilitas', []))->map(fn ($item) => is_array($item) ? ($item['id'] ?? null) : null))
                    ->filter(fn ($id) => is_numeric($id))
                    ->values();

                if ($ids->isEmpty()) {
                    return;
                }

                $umum = Fasilitas::query()
                    ->whereIn('id', $ids)
                    ->where('kategori', KategoriFasilitas::Umum->value)
                    ->orderBy('nama')
                    ->pluck('nama');

                if ($umum->isNotEmpty()) {
                    $validator->errors()->add(
                        'fasilitas',
                        'Fasilitas hotel ('.$umum->join(', ').') berlaku untuk semua tamu, jadi tidak perlu dipasang ke tipe kamar.',
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama_tipe' => 'nama tipe',
            'harga_per_malam' => 'harga per malam',
            'luas_m2' => 'luas kamar',
            'jenis_kasur' => 'jenis kasur',
            'fasilitas.*.id' => 'fasilitas',
            'fasilitas.*.keterangan' => 'keterangan fasilitas',
        ];
    }
}

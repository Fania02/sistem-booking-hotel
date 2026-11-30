<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Pemesanan oleh tamu yang sudah login. Data pemesan (nama, NIK, no HP)
 * diambil dari akun, jadi yang dikirim hanya tanggal dan kamar.
 */
class BookingRequest extends FormRequest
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
        return [
            'tgl_checkin' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'tgl_checkout' => ['required', 'date_format:Y-m-d', 'after:tgl_checkin'],
            'kamar_ids' => ['required', 'array', 'min:1', 'max:5'],
            'kamar_ids.*' => ['integer', 'distinct', Rule::exists('kamar', 'id')->whereNull('deleted_at')],
        ];
    }
}

<?php

namespace App\Http\Resources;

use App\Enums\StatusVerifikasi;
use App\Models\Reservasi;
use App\Services\ReservasiService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Reservasi */
class ReservasiResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_booking' => $this->kode_booking,
            'status' => $this->status->opsi(),
            'status_pembayaran' => $this->status_pembayaran->opsi(),
            'sumber' => $this->sumber->opsi(),
            'tgl_checkin' => $this->tgl_checkin->toDateString(),
            'tgl_checkout' => $this->tgl_checkout->toDateString(),
            'jumlah_malam' => $this->jumlahMalam(),
            'total_harga' => (float) $this->total_harga,
            'minimal_dp' => $this->minimalDp(),
            'batas_bayar' => $this->batas_bayar?->toIso8601String(),
            'batas_pembatalan' => $this->tgl_checkin->copy()->subDays((int) config('pembayaran.batas_pembatalan_hari', 3))->toDateString(),
            'total_dibayar' => $this->whenLoaded('pembayaran', fn () => round((float) $this->pembayaran->where('status', StatusVerifikasi::Diterima)->sum('jumlah_bayar'), 2)),
            'sisa_tagihan' => $this->whenLoaded('pembayaran', fn () => max(0.0, round((float) $this->total_harga - (float) $this->pembayaran->where('status', StatusVerifikasi::Diterima)->sum('jumlah_bayar'), 2))),
            'pembayaran' => PembayaranResource::collection($this->whenLoaded('pembayaran')),
            'tamu' => new TamuResource($this->whenLoaded('tamu')),
            'kamar' => DetailReservasiResource::collection($this->whenLoaded('detail')),
            'checkin_checkout' => $this->whenLoaded('checkinCheckout', fn () => $this->checkinCheckout === null ? null : [
                'waktu_checkin' => $this->checkinCheckout->waktu_checkin?->toIso8601String(),
                'waktu_checkout' => $this->checkinCheckout->waktu_checkout?->toIso8601String(),
                'catatan' => $this->checkinCheckout->catatan,
            ]),
            'pembatalan' => $this->whenLoaded('pembatalan', fn () => $this->pembatalan->last() === null ? null : [
                'alasan' => $this->pembatalan->last()->alasan,
                'status' => $this->pembatalan->last()->status->opsi(),
                'tgl_diproses' => $this->pembatalan->last()->tgl_diproses?->toIso8601String(),
                'catatan_petugas' => $this->pembatalan->last()->catatan_petugas,
            ]),
            'dibuat_pada' => $this->created_at?->toIso8601String(),
            'status_berikutnya' => array_map(fn ($s) => $s->opsi(), $this->status->transisiTersedia()),
            // Alasan sebuah status berikutnya belum bisa dipilih (mis. check-in sebelum lunas).
            'status_terkunci' => (object) collect($this->status->transisiTersedia())
                ->mapWithKeys(fn ($s) => [$s->value => ReservasiService::alasanTransisiTerkunci($this->resource, $s)])
                ->filter()
                ->all(),
        ];
    }
}

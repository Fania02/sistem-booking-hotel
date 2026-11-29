<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SumberReservasi;
use App\Http\Controllers\Controller;
use App\Http\Requests\BookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Reservasi;
use App\Services\ReservasiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function __construct(private ReservasiService $service) {}

    /**
     * Pemesanan oleh tamu yang login. Reservasi dibuat atas nama data tamu yang terhubung
     * ke akun; nama/NIK yang dikirim lewat body diabaikan.
     */
    public function store(BookingRequest $request): JsonResponse
    {
        $tamu = $request->user()->tamu;

        if ($tamu === null) {
            throw ValidationException::withMessages([
                'tamu' => 'Akun ini belum terhubung dengan data tamu. Hubungi resepsionis.',
            ]);
        }

        $data = $request->validated();

        // Kolom dibuat_oleh khusus petugas, jadi dikosongkan untuk pemesanan mandiri oleh tamu.
        $reservasi = $this->service->buat([
            'tamu_id' => $tamu->id,
            'tgl_checkin' => $data['tgl_checkin'],
            'tgl_checkout' => $data['tgl_checkout'],
            'sumber' => SumberReservasi::Online->value,
            'kamar_ids' => $data['kamar_ids'],
        ]);

        return (new BookingResource($reservasi->load('detail.kamar.tipeKamar')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Cek reservasi dengan kode booking + NIK pemesan.
     */
    public function show(Request $request, string $kode): BookingResource
    {
        $nik = $request->validate(['nik' => ['required', 'string']])['nik'];

        $reservasi = Reservasi::query()
            ->with('detail.kamar.tipeKamar')
            ->where('kode_booking', $kode)
            ->whereHas('tamu', fn ($q) => $q->where('nik', $nik))
            ->firstOrFail();

        return new BookingResource($reservasi);
    }
}

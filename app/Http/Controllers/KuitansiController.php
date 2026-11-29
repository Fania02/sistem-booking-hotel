<?php

namespace App\Http\Controllers;

use App\Enums\StatusVerifikasi;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Kuitansi untuk pembayaran yang sudah diterima. Hanya tamu pemilik reservasi dan petugas
 * yang boleh membukanya; selain itu dijawab 404 agar keberadaannya tidak bocor.
 */
class KuitansiController extends Controller
{
    public function __invoke(Request $request, Pembayaran $pembayaran): View
    {
        $user = $request->user();

        $bolehLihat = $user->adalahStaf()
            || Reservasi::query()->milikUser($user->id)->whereKey($pembayaran->reservasi_id)->exists();

        abort_unless($bolehLihat && $pembayaran->status === StatusVerifikasi::Diterima, Response::HTTP_NOT_FOUND);

        $pembayaran->load(['reservasi.tamu', 'reservasi.detail.kamar.tipeKamar', 'reservasi.pembayaran', 'verifikator']);
        $reservasi = $pembayaran->reservasi;

        $totalDiterima = (float) $reservasi->pembayaran
            ->where('status', StatusVerifikasi::Diterima)
            ->sum('jumlah_bayar');

        return view('kuitansi', [
            'pembayaran' => $pembayaran,
            'reservasi' => $reservasi,
            'nomor' => sprintf('KW-%s-%05d', $pembayaran->tgl_bayar?->format('Y') ?? now()->format('Y'), $pembayaran->id),
            'totalDiterima' => $totalDiterima,
            'sisa' => max(0.0, (float) $reservasi->total_harga - $totalDiterima),
        ]);
    }
}

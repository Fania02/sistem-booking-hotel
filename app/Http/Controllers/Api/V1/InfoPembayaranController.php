<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Tujuan pembayaran (QRIS dan rekening bank) untuk ditampilkan ke tamu.
 * Datanya diambil dari config/pembayaran.php sehingga bisa diganti tanpa mengubah kode.
 */
class InfoPembayaranController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $gambar = config('pembayaran.qris.gambar');

        return response()->json([
            'data' => [
                'contoh' => (bool) config('pembayaran.contoh'),
                'qris' => [
                    'nama_merchant' => config('pembayaran.qris.nama_merchant'),
                    'gambar_url' => filled($gambar) ? asset($gambar) : null,
                ],
                'rekening' => array_values(array_map(fn (array $item): array => [
                    'bank' => $item['bank'],
                    'nomor' => $item['nomor'],
                    'atas_nama' => $item['atas_nama'],
                ], config('pembayaran.rekening', []))),
                'petunjuk' => array_values(config('pembayaran.petunjuk', [])),
            ],
        ]);
    }
}

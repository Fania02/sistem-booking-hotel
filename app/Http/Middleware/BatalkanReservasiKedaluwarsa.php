<?php

namespace App\Http\Middleware;

use App\Services\ReservasiService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Sebelum setiap permintaan diproses, reservasi yang lewat batas bayar dibatalkan lebih dulu.
 * Dengan begitu kamar dan status selalu terbaru tanpa harus menjalankan scheduler saat demo.
 */
class BatalkanReservasiKedaluwarsa
{
    public function __construct(private readonly ReservasiService $service) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $this->service->batalkanYangLewatBatasBayar();
        } catch (Throwable $e) {
            report($e); // jangan sampai menggagalkan permintaan utama
        }

        return $next($request);
    }
}

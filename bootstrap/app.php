<?php

use App\Http\Middleware\BatalkanReservasiKedaluwarsa;
use App\Http\Middleware\PastikanPeran;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['peran' => PastikanPeran::class]);

        // Reservasi yang lewat batas bayar dibatalkan otomatis sebelum halaman/API diproses.
        $middleware->appendToGroup('web', BatalkanReservasiKedaluwarsa::class);
        $middleware->appendToGroup('api', BatalkanReservasiKedaluwarsa::class);

        // Cek peran sebelum model binding, supaya akun tanpa izin selalu mendapat 403 (bukan 404).
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: PastikanPeran::class);

        // Tamu yang sudah login tidak perlu membuka halaman masuk/daftar lagi.
        // Disamakan dengan arah setelah login (resources/js/pages/auth.js).
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->adalahStaf() ? '/admin/dashboard' : '/tamu/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

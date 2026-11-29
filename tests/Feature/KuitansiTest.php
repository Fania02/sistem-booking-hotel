<?php

use App\Enums\MetodePembayaran;
use App\Enums\StatusVerifikasi;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\Tamu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Akun tamu beserta satu pembayaran pada reservasinya.
 *
 * @return array{0: User, 1: Pembayaran}
 */
function pembayaranKuitansi(StatusVerifikasi $status = StatusVerifikasi::Diterima): array
{
    $user = User::factory()->create();
    $tamu = Tamu::factory()->create(['user_id' => $user->id, 'nama' => 'Sari Wulandari']);
    $reservasi = Reservasi::factory()->create(['tamu_id' => $tamu->id, 'total_harga' => 1000000]);

    $pembayaran = Pembayaran::create([
        'reservasi_id' => $reservasi->id,
        'jumlah_bayar' => 400000,
        'metode' => MetodePembayaran::Transfer,
        'tgl_bayar' => now(),
        'status' => $status,
    ]);

    return [$user, $pembayaran];
}

it('menampilkan kuitansi pembayaran yang diterima kepada tamu pemiliknya', function () {
    [$user, $pembayaran] = pembayaranKuitansi();

    $this->actingAs($user)->get("/kuitansi/{$pembayaran->id}")
        ->assertOk()
        ->assertSee('KUITANSI')
        ->assertSee($pembayaran->reservasi->kode_booking)
        ->assertSee('Sari Wulandari')
        ->assertSee('Rp 400.000');
});

it('tidak menampilkan kuitansi untuk pembayaran yang belum atau tidak diterima', function (StatusVerifikasi $status) {
    [$user, $pembayaran] = pembayaranKuitansi($status);

    $this->actingAs($user)->get("/kuitansi/{$pembayaran->id}")->assertNotFound();
})->with([
    [StatusVerifikasi::MenungguVerifikasi],
    [StatusVerifikasi::Ditolak],
]);

it('menyembunyikan kuitansi dari tamu lain dan pengunjung', function () {
    [, $pembayaran] = pembayaranKuitansi();

    $this->actingAs(User::factory()->create())->get("/kuitansi/{$pembayaran->id}")->assertNotFound();

    $this->app['auth']->forgetGuards();
    $this->get("/kuitansi/{$pembayaran->id}")->assertRedirect('/masuk');
});

it('membuka kuitansi untuk petugas', function () {
    [, $pembayaran] = pembayaranKuitansi();

    $this->actingAs(User::factory()->resepsionis()->create())->get("/kuitansi/{$pembayaran->id}")->assertOk();
    $this->actingAs(User::factory()->admin()->create())->get("/kuitansi/{$pembayaran->id}")->assertOk();
});

<?php

use App\Enums\StatusReservasi;
use App\Models\Kamar;
use App\Models\Reservasi;
use App\Models\Tamu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function dataBooking(array $override = []): array
{
    return [
        'tgl_checkin' => now()->addDays(3)->toDateString(),
        'tgl_checkout' => now()->addDays(5)->toDateString(),
        'kamar_ids' => [Kamar::factory()->create()->id],
        ...$override,
    ];
}

/**
 * Akun tamu yang sudah terhubung dengan data tamu (seperti hasil registrasi).
 *
 * @return array{0: User, 1: Tamu}
 */
function akunTamuBooking(): array
{
    $user = User::factory()->create();
    $tamu = Tamu::factory()->create(['user_id' => $user->id, 'nik' => '3372010101010001']);

    return [$user, $tamu];
}

it('membuat booking untuk tamu yang login memakai data tamu dari akunnya', function () {
    [$user, $tamu] = akunTamuBooking();

    $res = $this->actingAs($user)->postJson('/api/v1/booking', dataBooking())
        ->assertCreated()
        ->assertJsonPath('data.status.value', 'menunggu')
        ->assertJsonPath('data.jumlah_malam', 2)
        ->assertJsonCount(1, 'data.kamar');

    expect($res->json('data.kode_booking'))->toMatch('/^BK-\d{4}$/');

    $reservasi = Reservasi::first();
    expect($reservasi->tamu_id)->toBe($tamu->id)
        ->and($reservasi->sumber->value)->toBe('online')
        ->and($reservasi->dibuat_oleh)->toBeNull();

    $this->actingAs($user)->getJson('/api/v1/saya/reservasi')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $reservasi->id);
});

it('menolak booking dari pengunjung yang belum login dan dari petugas', function () {
    $this->postJson('/api/v1/booking', dataBooking())->assertUnauthorized();

    $this->actingAs(User::factory()->admin()->create())->postJson('/api/v1/booking', dataBooking())->assertForbidden();
    $this->actingAs(User::factory()->resepsionis()->create())->postJson('/api/v1/booking', dataBooking())->assertForbidden();

    expect(Reservasi::count())->toBe(0);
});

it('menolak booking dari akun tamu yang belum punya data tamu', function () {
    $this->actingAs(User::factory()->create())->postJson('/api/v1/booking', dataBooking())
        ->assertUnprocessable()->assertJsonValidationErrors('tamu');

    expect(Reservasi::count())->toBe(0);
});

it('mengabaikan nama dan NIK yang dikirim dan tidak membuat tamu baru', function () {
    [$user, $tamu] = akunTamuBooking();

    $this->actingAs($user)->postJson('/api/v1/booking', dataBooking([
        'nama' => 'Orang Lain',
        'nik' => '3372010101010099',
        'tamu_id' => Tamu::factory()->create()->id,
    ]))->assertCreated();

    expect(Reservasi::first()->tamu_id)->toBe($tamu->id)
        ->and(Tamu::where('nik', '3372010101010099')->exists())->toBeFalse();
});

it('tidak membocorkan data tamu pada respons booking', function () {
    [$user] = akunTamuBooking();

    $this->actingAs($user)->postJson('/api/v1/booking', dataBooking())
        ->assertCreated()
        ->assertJsonMissingPath('data.tamu')
        ->assertJsonMissing(['nik' => '3372010101010001']);
});

it('menolak booking yang tidak valid atau bentrok', function () {
    [$user] = akunTamuBooking();
    $this->actingAs($user);

    $this->postJson('/api/v1/booking', dataBooking(['tgl_checkin' => '2020-01-01']))->assertUnprocessable()->assertJsonValidationErrors('tgl_checkin');
    $this->postJson('/api/v1/booking', dataBooking(['tgl_checkout' => now()->addDays(3)->toDateString()]))->assertUnprocessable()->assertJsonValidationErrors('tgl_checkout');
    $this->postJson('/api/v1/booking', dataBooking(['kamar_ids' => []]))->assertUnprocessable()->assertJsonValidationErrors('kamar_ids');

    $data = dataBooking();
    $this->postJson('/api/v1/booking', $data)->assertCreated();
    $this->postJson('/api/v1/booking', $data)->assertUnprocessable()->assertJsonValidationErrors('kamar_ids');
});

it('tidak menerima status atau total dari tamu', function () {
    [$user] = akunTamuBooking();

    $this->actingAs($user)->postJson('/api/v1/booking', dataBooking(['status' => 'selesai', 'total_harga' => 1, 'sumber' => 'walk-in']))->assertCreated();

    $reservasi = Reservasi::first();
    expect($reservasi->status)->toBe(StatusReservasi::Menunggu)
        ->and($reservasi->sumber->value)->toBe('online')
        ->and((float) $reservasi->total_harga)->toBeGreaterThan(1.0);
});

it('mengecek reservasi dengan kode booking dan NIK', function () {
    [$user] = akunTamuBooking();
    $kode = $this->actingAs($user)->postJson('/api/v1/booking', dataBooking())->json('data.kode_booking');

    $this->app['auth']->forgetGuards();

    $this->getJson("/api/v1/booking/{$kode}?nik=3372010101010001")->assertOk()->assertJsonPath('data.kode_booking', $kode);
    $this->getJson("/api/v1/booking/{$kode}?nik=3372010101010002")->assertNotFound();
    $this->getJson("/api/v1/booking/{$kode}")->assertUnprocessable();
    $this->getJson('/api/v1/booking/BK-9999?nik=3372010101010001')->assertNotFound();
});

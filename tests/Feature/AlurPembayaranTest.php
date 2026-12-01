<?php

use App\Enums\StatusPembatalan;
use App\Enums\StatusPembayaran;
use App\Enums\StatusReservasi;
use App\Models\Kamar;
use App\Models\Pembatalan;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\Tamu;
use App\Models\TipeKamar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/*
| Alur pembayaran & pembatalan yang disepakati kelompok:
| - booking → batas bayar DP 24 jam; lewat batas tanpa bayar → batal otomatis
| - DP minimal 50% diterima → reservasi otomatis terkonfirmasi
| - check-in hanya bila lunas
| - tamu: belum bayar → batal langsung; sudah bayar → ajukan, paling lambat H-3
| - profil tamu: ubah data diri & password
*/

function akunTamuAlur(): array
{
    $user = User::factory()->create(['password' => Hash::make('password')]);
    $tamu = Tamu::factory()->create(['user_id' => $user->id]);

    return [$user, $tamu];
}

function kamarSeharga(int $harga = 500000): Kamar
{
    return Kamar::factory()->create(['tipe_kamar_id' => TipeKamar::factory()->create(['harga_per_malam' => $harga])->id]);
}

function reservasiTamu(Tamu $tamu, array $atribut = []): Reservasi
{
    $r = Reservasi::factory()->create([
        'tamu_id' => $tamu->id,
        'tgl_checkin' => now()->addDays(10)->toDateString(),
        'tgl_checkout' => now()->addDays(12)->toDateString(),
        ...$atribut,
    ]);
    $r->tambahKamar(kamarSeharga());
    $r->hitungUlangTotal();

    return $r->fresh();
}

it('booking memberi batas bayar 24 jam dan minimal DP 50%', function () {
    [$user] = akunTamuAlur();
    $kamar = kamarSeharga(500000);

    $this->actingAs($user)->postJson('/api/v1/booking', [
        'tgl_checkin' => now()->addDays(7)->toDateString(),
        'tgl_checkout' => now()->addDays(9)->toDateString(),
        'kamar_ids' => [$kamar->id],
    ])->assertCreated()
        ->assertJsonPath('data.status.value', 'menunggu')
        ->assertJsonPath('data.minimal_dp', 500000);

    $r = Reservasi::first();
    expect($r->batas_bayar->diffInMinutes(now()->addHours(24), true))->toBeLessThan(2);
});

it('batas bayar tidak melewati hari check-in', function () {
    [$user] = akunTamuAlur();

    $this->actingAs($user)->postJson('/api/v1/booking', [
        'tgl_checkin' => now()->toDateString(),
        'tgl_checkout' => now()->addDay()->toDateString(),
        'kamar_ids' => [kamarSeharga()->id],
    ])->assertCreated();

    expect(Reservasi::first()->batas_bayar->lessThanOrEqualTo(now()->endOfDay()))->toBeTrue();
});

it('bukti DP 50% yang diterima resepsionis membuat reservasi otomatis terkonfirmasi', function () {
    Storage::fake('public');
    [$user, $tamu] = akunTamuAlur();
    $r = reservasiTamu($tamu, ['batas_bayar' => now()->addHours(20)]);
    $total = (float) $r->total_harga;

    // kurang dari DP ditolak
    $this->actingAs($user)->post("/api/v1/saya/reservasi/{$r->id}/pembayaran", [
        'jumlah_bayar' => $total * 0.3, 'metode' => 'transfer', 'bukti_bayar' => UploadedFile::fake()->image('b.jpg'),
    ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('jumlah_bayar');

    $this->actingAs($user)->post("/api/v1/saya/reservasi/{$r->id}/pembayaran", [
        'jumlah_bayar' => $total / 2, 'metode' => 'transfer', 'bukti_bayar' => UploadedFile::fake()->image('b.jpg'),
    ], ['Accept' => 'application/json'])->assertCreated();

    expect($r->fresh()->status)->toBe(StatusReservasi::Menunggu);

    $resepsionis = User::factory()->resepsionis()->create();
    $this->actingAs($resepsionis)->postJson('/api/v1/pembayaran/'.Pembayaran::first()->id.'/verifikasi', ['status' => 'diterima'])->assertOk();

    expect($r->fresh())
        ->status->toBe(StatusReservasi::Dikonfirmasi)
        ->status_pembayaran->toBe(StatusPembayaran::Dp);
});

it('reservasi yang lewat batas bayar tanpa pembayaran otomatis batal dan kamarnya bebas', function () {
    [$user, $tamu] = akunTamuAlur();
    $lewat = reservasiTamu($tamu, ['batas_bayar' => now()->subMinute()]);
    $masihBerlaku = reservasiTamu($tamu, ['batas_bayar' => now()->addHour()]);
    $sedangDicek = reservasiTamu($tamu, ['batas_bayar' => now()->subMinute()]);
    Pembayaran::create([
        'reservasi_id' => $sedangDicek->id, 'jumlah_bayar' => 500000, 'metode' => 'transfer',
        'tgl_bayar' => now(), 'status' => 'menunggu_verifikasi',
    ]);

    // permintaan apa pun memicu pembatalan otomatis
    $this->getJson('/api/v1/tipe-kamar')->assertOk();

    expect($lewat->fresh()->status)->toBe(StatusReservasi::Batal)
        ->and($masihBerlaku->fresh()->status)->toBe(StatusReservasi::Menunggu)
        ->and($sedangDicek->fresh()->status)->toBe(StatusReservasi::Menunggu)
        ->and(Pembatalan::where('reservasi_id', $lewat->id)->first())
        ->status->toBe(StatusPembatalan::Disetujui)
        ->alasan->toContain('otomatis');
});

it('perintah artisan juga membatalkan reservasi kedaluwarsa', function () {
    [, $tamu] = akunTamuAlur();
    $lewat = reservasiTamu($tamu, ['batas_bayar' => now()->subHour()]);

    $this->artisan('reservasi:batalkan-kedaluwarsa')->expectsOutputToContain('1 reservasi')->assertSuccessful();

    expect($lewat->fresh()->status)->toBe(StatusReservasi::Batal);
});

it('konfirmasi manual butuh DP dan check-in butuh lunas', function () {
    [, $tamu] = akunTamuAlur();
    $r = reservasiTamu($tamu);
    $staf = User::factory()->resepsionis()->create();

    $this->actingAs($staf)->getJson("/api/v1/reservasi/{$r->id}")
        ->assertJsonPath('data.status_terkunci.dikonfirmasi', fn ($v) => str_contains($v, 'DP'));
    $this->actingAs($staf)->postJson("/api/v1/reservasi/{$r->id}/status", ['status' => 'dikonfirmasi'])->assertUnprocessable();

    $r->update(['status' => StatusReservasi::Dikonfirmasi, 'status_pembayaran' => StatusPembayaran::Dp]);
    $this->actingAs($staf)->postJson("/api/v1/reservasi/{$r->id}/status", ['status' => 'checkin'])
        ->assertUnprocessable()->assertJsonPath('errors.status.0', fn ($v) => str_contains($v, 'lunas'));
});

it('tamu membatalkan langsung reservasi yang belum dibayar', function () {
    [$user, $tamu] = akunTamuAlur();
    $r = reservasiTamu($tamu, ['tgl_checkin' => now()->addDay()->toDateString(), 'tgl_checkout' => now()->addDays(2)->toDateString()]);

    $this->actingAs($user)->postJson("/api/v1/saya/reservasi/{$r->id}/pembatalan", ['alasan' => 'Salah pilih tanggal'])
        ->assertCreated()->assertJsonPath('data.status.value', 'disetujui');

    expect($r->fresh()->status)->toBe(StatusReservasi::Batal);
});

it('tamu yang sudah membayar mengajukan pembatalan paling lambat H-3', function () {
    [$user, $tamu] = akunTamuAlur();
    $dekat = reservasiTamu($tamu, [
        'status' => StatusReservasi::Dikonfirmasi, 'status_pembayaran' => StatusPembayaran::Dp,
        'tgl_checkin' => now()->addDays(2)->toDateString(), 'tgl_checkout' => now()->addDays(3)->toDateString(),
    ]);
    $jauh = reservasiTamu($tamu, ['status' => StatusReservasi::Dikonfirmasi, 'status_pembayaran' => StatusPembayaran::Dp]);
    $tepatH3 = reservasiTamu($tamu, [
        'status' => StatusReservasi::Dikonfirmasi, 'status_pembayaran' => StatusPembayaran::Dp,
        'tgl_checkin' => now()->addDays(3)->toDateString(), 'tgl_checkout' => now()->addDays(4)->toDateString(),
    ]);

    $this->actingAs($user)->postJson("/api/v1/saya/reservasi/{$dekat->id}/pembatalan", ['alasan' => 'Ada acara'])
        ->assertUnprocessable()->assertJsonPath('errors.status.0', fn ($v) => str_contains($v, 'H-3'));

    $this->actingAs($user)->postJson("/api/v1/saya/reservasi/{$jauh->id}/pembatalan", ['alasan' => 'Ada acara'])
        ->assertCreated()->assertJsonPath('data.status.value', 'diajukan');
    $this->actingAs($user)->postJson("/api/v1/saya/reservasi/{$tepatH3->id}/pembatalan", ['alasan' => 'Ada acara'])
        ->assertCreated();

    expect($jauh->fresh()->status)->toBe(StatusReservasi::Dikonfirmasi);
});

it('tamu melihat dan mengubah profilnya; nama di data tamu ikut berubah', function () {
    [$user, $tamu] = akunTamuAlur();

    $this->actingAs($user)->getJson('/api/v1/saya/profil')
        ->assertOk()->assertJsonPath('data.email', $user->email)->assertJsonPath('data.nik', $tamu->nik);

    $this->actingAs($user)->putJson('/api/v1/saya/profil', ['name' => '', 'no_hp' => 'abc'])
        ->assertUnprocessable()->assertJsonValidationErrors(['name', 'no_hp']);

    $this->actingAs($user)->putJson('/api/v1/saya/profil', ['name' => 'Budi Baru', 'no_hp' => '081299990000', 'alamat' => 'Solo'])
        ->assertOk()->assertJsonPath('data.name', 'Budi Baru');

    expect($tamu->fresh())->nama->toBe('Budi Baru')->no_hp->toBe('081299990000')->alamat->toBe('Solo')
        ->and($user->fresh()->name)->toBe('Budi Baru');
});

it('tamu mengganti password dengan password lama yang benar', function () {
    [$user] = akunTamuAlur();

    $this->actingAs($user)->putJson('/api/v1/saya/password', [
        'password_lama' => 'salah', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
    ])->assertUnprocessable()->assertJsonValidationErrors('password_lama');

    $this->actingAs($user)->putJson('/api/v1/saya/password', [
        'password_lama' => 'password', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
    ])->assertOk();

    expect(Hash::check('rahasia123', $user->fresh()->password))->toBeTrue();
});

it('profil hanya untuk tamu yang login', function () {
    $this->getJson('/api/v1/saya/profil')->assertUnauthorized();
    $this->get('/tamu/profil')->assertRedirect('/masuk');
    $this->actingAs(User::factory()->admin()->create())->getJson('/api/v1/saya/profil')->assertForbidden();
    $this->get('/tamu/profil')->assertForbidden();
    $this->get('/tamu/dashboard')->assertForbidden();
});

it('halaman profil tamu tampil', function () {
    [$user] = akunTamuAlur();

    $this->actingAs($user)->get('/tamu/profil')->assertOk()->assertSee('Profil Saya');
});

it('data contoh: BK-0008 yang lewat batas bayar batal otomatis saat aplikasi dibuka', function () {
    $this->seed();

    expect(Reservasi::where('kode_booking', 'BK-0008')->first()->status)->toBe(StatusReservasi::Menunggu);

    $this->get('/')->assertOk();

    expect(Reservasi::where('kode_booking', 'BK-0008')->first()->status)->toBe(StatusReservasi::Batal)
        ->and(Reservasi::where('kode_booking', 'BK-0009')->first()->status)->toBe(StatusReservasi::Menunggu)
        ->and(Reservasi::where('kode_booking', 'BK-0003')->first()->status)->toBe(StatusReservasi::Menunggu);
});

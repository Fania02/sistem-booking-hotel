<?php

/*
| Test regresi untuk bug yang ditemukan saat demo (lihat CARA-MENJALANKAN.md › Perbaikan bug).
*/

use App\Enums\StatusPembatalan;
use App\Enums\StatusPembayaran;
use App\Enums\StatusReservasi;
use App\Models\Kamar;
use App\Models\Pembatalan;
use App\Models\Reservasi;
use App\Models\Tamu;
use App\Models\TipeKamar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function tamuDemoDenganReservasi(array $attr = []): array
{
    $user = User::factory()->create();
    $tamu = Tamu::factory()->create(['user_id' => $user->id]);
    $reservasi = Reservasi::factory()->create(['tamu_id' => $tamu->id, 'total_harga' => 1000000, 'status' => StatusReservasi::Dikonfirmasi, ...$attr]);

    return [$user, $reservasi];
}

it('menolak bukti bayar tamu yang bersama bukti lain (menunggu verifikasi) melebihi tagihan', function () {
    Storage::fake('public');
    [$user, $r] = tamuDemoDenganReservasi();
    $kirim = fn (int $jumlah) => $this->actingAs($user)->postJson("/api/v1/saya/reservasi/{$r->id}/pembayaran", [
        'jumlah_bayar' => $jumlah, 'metode' => 'transfer', 'bukti_bayar' => UploadedFile::fake()->image('b.jpg'),
    ]);

    $kirim(700000)->assertCreated();
    $kirim(400000)->assertUnprocessable()->assertJsonValidationErrors('jumlah_bayar');
    $kirim(300000)->assertCreated();
});

it('riwayat tamu mengirim semua reservasi (tidak terpotong 10) dan catatan petugas pembatalan', function () {
    [$user, $r] = tamuDemoDenganReservasi();
    Reservasi::factory()->count(11)->create(['tamu_id' => $r->tamu_id]);
    Pembatalan::query()->create([
        'reservasi_id' => $r->id, 'alasan' => 'Jadwal berubah', 'tgl_pengajuan' => now(),
        'status' => StatusPembatalan::Ditolak, 'catatan_petugas' => 'Sudah lewat batas waktu',
    ]);

    $json = $this->actingAs($user)->getJson('/api/v1/saya/reservasi')->assertOk()->json('data');

    expect($json)->toHaveCount(12);
    expect(collect($json)->firstWhere('id', $r->id)['pembatalan']['catatan_petugas'])->toBe('Sudah lewat batas waktu');
});

it('nomor kamar yang pernah dihapus bisa dipakai lagi (kamar lama dipulihkan)', function () {
    $admin = User::factory()->admin()->create();
    $kamar = Kamar::factory()->create(['nomor_kamar' => '909']);
    $tipeBaru = TipeKamar::factory()->create();

    $this->actingAs($admin)->deleteJson("/api/v1/kamar/{$kamar->id}")->assertNoContent();

    $this->actingAs($admin)->postJson('/api/v1/kamar', [
        'nomor_kamar' => '909', 'tipe_kamar_id' => $tipeBaru->id, 'lantai' => 9, 'status' => 'tersedia',
    ])->assertCreated()->assertJsonPath('data.id', $kamar->id)->assertJsonPath('data.tipe_kamar_id', $tipeBaru->id);

    expect(Kamar::query()->where('nomor_kamar', '909')->count())->toBe(1);
});

it('catatan check-out tidak menimpa catatan check-in', function () {
    $staf = User::factory()->resepsionis()->create();
    $r = Reservasi::factory()->create(['status' => StatusReservasi::Dikonfirmasi, 'status_pembayaran' => StatusPembayaran::Lunas]);

    $this->actingAs($staf)->postJson("/api/v1/reservasi/{$r->id}/status", ['status' => 'checkin', 'catatan' => 'Minta extra bed'])->assertOk();
    $this->actingAs($staf)->postJson("/api/v1/reservasi/{$r->id}/status", ['status' => 'selesai', 'catatan' => 'Kunci dikembalikan'])
        ->assertOk()
        ->assertJsonPath('data.checkin_checkout.catatan', "Minta extra bed\nCheck-out: Kunci dikembalikan");
});

it('halaman publik menandai status login di body untuk alur booking', function () {
    $this->get('/')->assertOk()->assertSee('data-akun=""', false);
    $this->actingAs(User::factory()->create())->get('/')->assertSee('data-akun="tamu"', false)->assertSee('Dipesan atas nama');
    $this->actingAs(User::factory()->admin()->create())->get('/')->assertSee('data-akun="staf"', false);
});

it('resepsionis tidak melihat form tambah tipe kamar & fasilitas di halaman tamu', function () {
    $this->actingAs(User::factory()->resepsionis()->create())->get('/admin/tamu')
        ->assertOk()
        ->assertDontSee('id="form-tipe"', false)
        ->assertDontSee('Tambah Fasilitas Hotel')
        ->assertSee('data-peran="resepsionis"', false);
});

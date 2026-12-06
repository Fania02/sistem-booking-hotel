<?php

use App\Enums\KategoriFasilitas;
use App\Models\Fasilitas;
use App\Models\TipeKamar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function adminRincianTipe(): User
{
    return User::factory()->admin()->create();
}

function fasilitasRincian(string $nama, KategoriFasilitas $kategori): Fasilitas
{
    return Fasilitas::query()->create(['nama' => $nama, 'kategori' => $kategori->value]);
}

it('menyimpan rincian tipe kamar beserta keterangan porsi fasilitas', function () {
    $ac = fasilitasRincian('AC', KategoriFasilitas::Kamar);
    $sarapan = fasilitasRincian('Sarapan', KategoriFasilitas::Makanan);
    $lateCheckout = fasilitasRincian('Late check-out', KategoriFasilitas::Layanan);

    $respons = $this->actingAs(adminRincianTipe())->postJson('/api/v1/tipe-kamar', [
        'nama_tipe' => 'Deluxe',
        'harga_per_malam' => 550000,
        'kapasitas' => 2,
        'luas_m2' => 28,
        'jenis_kasur' => '1 King',
        'pemandangan' => 'Kota',
        'fasilitas' => [
            ['id' => $ac->id],
            ['id' => $sarapan->id, 'keterangan' => '2 orang'],
            ['id' => $lateCheckout->id, 'keterangan' => 'sampai 14.00'],
        ],
    ]);

    $respons->assertCreated()
        ->assertJsonPath('data.luas_m2', 28)
        ->assertJsonPath('data.jenis_kasur', '1 King')
        ->assertJsonPath('data.pemandangan', 'Kota')
        ->assertJsonPath('data.fasilitas_per_kategori.kamar.0.teks', 'AC')
        ->assertJsonPath('data.fasilitas_per_kategori.makanan.0.teks', 'Sarapan (2 orang)')
        ->assertJsonPath('data.fasilitas_per_kategori.layanan.0.keterangan', 'sampai 14.00');

    $this->assertDatabaseHas('fasilitas_tipe_kamar', [
        'tipe_kamar_id' => $respons->json('data.id'),
        'fasilitas_id' => $sarapan->id,
        'keterangan' => '2 orang',
    ]);
});

it('tetap menerima fasilitas_ids tanpa menghapus keterangan yang sudah ada', function () {
    $sarapan = fasilitasRincian('Sarapan', KategoriFasilitas::Makanan);
    $tv = fasilitasRincian('TV', KategoriFasilitas::Kamar);
    $tipe = TipeKamar::factory()->create();
    $tipe->fasilitas()->attach($sarapan->id, ['keterangan' => '2 orang']);

    $this->actingAs(adminRincianTipe())->putJson("/api/v1/tipe-kamar/{$tipe->id}", [
        'nama_tipe' => $tipe->nama_tipe,
        'harga_per_malam' => 400000,
        'kapasitas' => 2,
        'fasilitas_ids' => [$sarapan->id, $tv->id],
    ])->assertOk()->assertJsonCount(2, 'data.fasilitas');

    expect($tipe->fresh()->fasilitas()->where('fasilitas.id', $sarapan->id)->first()->pivot->keterangan)->toBe('2 orang');
});

it('mengganti keterangan saat fasilitas dikirim ulang', function () {
    $sarapan = fasilitasRincian('Sarapan', KategoriFasilitas::Makanan);
    $tipe = TipeKamar::factory()->create();
    $tipe->fasilitas()->attach($sarapan->id, ['keterangan' => '2 orang']);

    $this->actingAs(adminRincianTipe())->putJson("/api/v1/tipe-kamar/{$tipe->id}", [
        'nama_tipe' => $tipe->nama_tipe,
        'harga_per_malam' => 400000,
        'kapasitas' => 4,
        'fasilitas' => [['id' => $sarapan->id, 'keterangan' => '4 orang']],
    ])->assertOk()->assertJsonPath('data.fasilitas_per_kategori.makanan.0.teks', 'Sarapan (4 orang)');
});

it('menolak fasilitas hotel (umum) dipasang ke tipe kamar', function (string $field) {
    $kolam = fasilitasRincian('Kolam renang', KategoriFasilitas::Umum);
    $isi = $field === 'fasilitas' ? [['id' => $kolam->id]] : [$kolam->id];

    $this->actingAs(adminRincianTipe())->postJson('/api/v1/tipe-kamar', [
        'nama_tipe' => 'Family',
        'harga_per_malam' => 750000,
        'kapasitas' => 4,
        $field => $isi,
    ])->assertUnprocessable()->assertJsonValidationErrors('fasilitas');
})->with(['fasilitas', 'fasilitas_ids']);

it('memvalidasi rincian tipe kamar', function () {
    $this->actingAs(adminRincianTipe())->postJson('/api/v1/tipe-kamar', [
        'nama_tipe' => 'Aneh',
        'harga_per_malam' => 100000,
        'kapasitas' => 2,
        'luas_m2' => 0,
        'jenis_kasur' => str_repeat('a', 51),
        'fasilitas' => [['keterangan' => '2 orang']],
    ])->assertUnprocessable()->assertJsonValidationErrors(['luas_m2', 'jenis_kasur', 'fasilitas.0.id']);
});

it('menampilkan rincian di daftar tipe kamar publik', function () {
    $sarapan = fasilitasRincian('Sarapan', KategoriFasilitas::Makanan);
    $tipe = TipeKamar::factory()->create(['luas_m2' => 36, 'jenis_kasur' => '2 Queen']);
    $tipe->fasilitas()->attach($sarapan->id, ['keterangan' => '4 orang']);

    $this->getJson('/api/v1/tipe-kamar')
        ->assertOk()
        ->assertJsonPath('data.0.luas_m2', 36)
        ->assertJsonPath('data.0.jenis_kasur', '2 Queen')
        ->assertJsonPath('data.0.fasilitas.0.kategori.value', 'makanan')
        ->assertJsonPath('data.0.fasilitas.0.keterangan', '4 orang')
        ->assertJsonPath('data.0.fasilitas_per_kategori.makanan.0.teks', 'Sarapan (4 orang)');
});

it('memberi kategori kamar bila fasilitas baru dibuat tanpa kategori', function () {
    $this->actingAs(adminRincianTipe())->postJson('/api/v1/fasilitas', ['nama' => 'Kulkas mini'])
        ->assertCreated()
        ->assertJsonPath('data.kategori.value', 'kamar');

    $this->actingAs(adminRincianTipe())->postJson('/api/v1/fasilitas', ['nama' => 'Dessert malam', 'kategori' => 'makanan'])
        ->assertCreated()
        ->assertJsonPath('data.kategori.label', 'Termasuk makanan');

    $this->actingAs(adminRincianTipe())->postJson('/api/v1/fasilitas', ['nama' => 'Helipad', 'kategori' => 'bebas'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('kategori');
});

it('menyaring fasilitas berdasarkan kategori', function () {
    fasilitasRincian('Kolam renang', KategoriFasilitas::Umum);
    fasilitasRincian('Gym', KategoriFasilitas::Umum);
    fasilitasRincian('AC', KategoriFasilitas::Kamar);

    $this->getJson('/api/v1/fasilitas?kategori=umum')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.nama', 'Gym');

    $this->getJson('/api/v1/fasilitas?kategori=bebas')->assertUnprocessable();
});

it('melepas fasilitas dari tipe kamar saat diubah menjadi fasilitas hotel', function () {
    $kolam = fasilitasRincian('Kolam renang', KategoriFasilitas::Kamar);
    $tipe = TipeKamar::factory()->create();
    $tipe->fasilitas()->attach($kolam->id);

    $this->actingAs(adminRincianTipe())->putJson("/api/v1/fasilitas/{$kolam->id}", [
        'nama' => 'Kolam renang',
        'kategori' => 'umum',
    ])->assertOk()->assertJsonPath('data.kategori.value', 'umum');

    expect($tipe->fasilitas()->count())->toBe(0);
});

it('hanya admin yang boleh menyimpan rincian tipe kamar', function () {
    $this->actingAs(User::factory()->resepsionis()->create())->postJson('/api/v1/tipe-kamar', [
        'nama_tipe' => 'Deluxe', 'harga_per_malam' => 550000, 'kapasitas' => 2, 'luas_m2' => 28,
    ])->assertForbidden();
});

<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('menampilkan tujuan pembayaran QRIS dan rekening tanpa login', function () {
    $this->getJson('/api/v1/info-pembayaran')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                'contoh',
                'qris' => ['nama_merchant', 'gambar_url'],
                'rekening' => [['bank', 'nomor', 'atas_nama']],
                'petunjuk',
            ],
        ])
        ->assertJsonPath('data.qris.gambar_url', asset('images/pembayaran/qris-contoh.svg'));
});

it('mengikuti isi config pembayaran', function () {
    config()->set('pembayaran', [
        'contoh' => false,
        'qris' => ['nama_merchant' => 'Hotel Uji', 'gambar' => ''],
        'rekening' => [
            ['bank' => 'BRI', 'nomor' => '111', 'atas_nama' => 'Hotel Uji'],
            ['bank' => 'Mandiri', 'nomor' => '222', 'atas_nama' => 'Hotel Uji'],
        ],
        'petunjuk' => ['Bayar sebelum check-in.'],
    ]);

    $this->getJson('/api/v1/info-pembayaran')
        ->assertOk()
        ->assertJsonPath('data.contoh', false)
        ->assertJsonPath('data.qris.nama_merchant', 'Hotel Uji')
        ->assertJsonPath('data.qris.gambar_url', null)
        ->assertJsonCount(2, 'data.rekening')
        ->assertJsonPath('data.rekening.1.bank', 'Mandiri')
        ->assertJsonPath('data.petunjuk.0', 'Bayar sebelum check-in.');
});

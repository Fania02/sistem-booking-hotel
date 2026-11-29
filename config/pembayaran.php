<?php

/*
| Tujuan pembayaran yang ditampilkan ke tamu (lewat GET /api/v1/info-pembayaran).
| ⚠ Isi di bawah hanya CONTOH. Ganti dengan rekening dan QRIS hotel yang sebenarnya,
|   lalu ubah 'contoh' menjadi false.
|
| Gambar QRIS diletakkan di folder public/, misalnya public/images/pembayaran/qris.png,
| lalu tulis jalurnya tanpa "public/" pada 'gambar'.
*/
return [
    'contoh' => true,

    'qris' => [
        'nama_merchant' => 'Royal Hotel',
        'gambar' => 'images/pembayaran/qris-contoh.svg',
    ],

    // Boleh lebih dari satu rekening.
    'rekening' => [
        [
            'bank' => 'BCA',
            'nomor' => '1234567890',
            'atas_nama' => 'PT Royal Hotel Indonesia',
        ],
    ],

    'petunjuk' => [
        'Bayar sesuai total tagihan atau minimal uang muka yang disepakati.',
        'Pembayaran lewat QRIS dibatasi maksimal Rp10.000.000 per transaksi; untuk nominal lebih besar gunakan transfer bank.',
        'Setelah membayar, unggah foto bukti pembayaran di halaman Reservasi Saya.',
        'Pembayaran diperiksa resepsionis; status reservasi berubah setelah diverifikasi.',
    ],
];

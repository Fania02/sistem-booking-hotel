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

    // Uang muka minimal (persen dari total) agar reservasi otomatis terkonfirmasi.
    'minimal_dp_persen' => 50,

    // Lama waktu tamu membayar DP setelah booking. Lewat dari ini, reservasi batal otomatis.
    'batas_bayar_jam' => 24,

    // Tamu yang sudah membayar boleh mengajukan pembatalan paling lambat H-sekian sebelum check-in.
    'batas_pembatalan_hari' => 3,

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
        'Bayar minimal uang muka (DP) 50% dalam 24 jam setelah booking, atau langsung lunas. Lewat dari 24 jam tanpa pembayaran, reservasi batal otomatis.',
        'Pembayaran lewat QRIS dibatasi maksimal Rp10.000.000 per transaksi; untuk nominal lebih besar gunakan transfer bank.',
        'Setelah membayar, unggah foto bukti pembayaran di halaman Reservasi Saya.',
        'Pembayaran diperiksa resepsionis. Setelah DP diterima, reservasi otomatis terkonfirmasi.',
        'Sisa tagihan dilunasi paling lambat saat check-in (transfer dari halaman Reservasi Saya atau tunai di resepsionis).',
    ],
];

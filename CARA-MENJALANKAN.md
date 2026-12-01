# Royal Hotel — Cara Menjalankan

Sistem booking hotel berbasis **Laravel (PHP 8.4)** + **MySQL** (`db_hotel`).
Back end berupa REST API `/api/v1/*`; tampilan memakai Blade + JavaScript (Vite + Tailwind).

## Persiapan (sekali saja)
1. Nyalakan **MySQL** di XAMPP (Apache tidak perlu).
2. Pastikan database `db_hotel` sudah ada (buat di TablePlus bila belum).
3. Di folder proyek:
   ```powershell
   composer install
   npm install
   copy .env.example .env
   php artisan key:generate
   php artisan migrate:fresh --seed
   php artisan storage:link
   npm run build
   ```

## Menjalankan
Klik dua kali **`jalankan.bat`**, lalu buka http://127.0.0.1:8000
(server dijalankan dengan batas upload 10 MB supaya upload bukti bayar tidak gagal).

- Mengembalikan data contoh seperti awal (misalnya sebelum demo): **`reset-data.bat`**
  atau `php artisan migrate:fresh --seed`.
- Menjalankan test: `php artisan test`.
- Setiap mengubah file JS/CSS: `npm run build`.

## Akun contoh (password semua: `password`)
| Peran | Email | Bisa apa |
|---|---|---|
| Admin | admin@royalhotel.test | Semua menu, termasuk Data Master (kamar, tipe, fasilitas) dan Kelola Akun |
| Resepsionis | resepsionis@royalhotel.test | Reservasi & walk-in, check-in/out, verifikasi pembayaran, proses pembatalan |
| Tamu | budi@royalhotel.test | Booking, bayar DP/pelunasan, batalkan, kuitansi, profil |

## Alur pemesanan
| Langkah | Aturan |
|---|---|
| Booking | Wajib login sebagai tamu. Reservasi berstatus **Menunggu** dengan batas bayar **24 jam** |
| Bayar DP | Minimal **50%** dari total, lewat transfer/QRIS lalu upload bukti |
| Verifikasi | Resepsionis memeriksa bukti. Setelah DP diterima, reservasi **otomatis Dikonfirmasi** |
| Tidak bayar | Lewat 24 jam tanpa pembayaran → **otomatis Batal**, kamar kembali tersedia |
| Pelunasan | Transfer dari halaman tamu atau tunai di resepsionis |
| Check-in | Hanya bisa bila sudah **Lunas** |
| Pembatalan | Belum bayar → tamu bisa batal langsung. Sudah bayar → diajukan, paling lambat **H-3**, disetujui/ditolak petugas |
| Walk-in | Resepsionis membuat reservasi lalu mencatat pembayaran tunai → otomatis terkonfirmasi |

Angka DP, batas bayar, dan H-3 bisa diubah di `config/pembayaran.php`.

## Data contoh untuk demo (tanggal selalu mengikuti hari ini)
| Kode | Keadaan | Dipakai untuk |
|---|---|---|
| BK-0001 | Budi, sedang menginap, lunas | Riwayat tamu & kuitansi |
| BK-0003 | Menunggu, bukti DP QRIS menunggu verifikasi | Resepsionis menerima → otomatis dikonfirmasi |
| BK-0006 | Dikonfirmasi (2 kamar), ada pengajuan pembatalan | Menyetujui/menolak pembatalan |
| BK-0007 | Check-in hari ini, baru DP | Check-in ditolak → catat pelunasan → check-in |
| BK-0008 | Tidak dibayar, lewat batas bayar | Otomatis batal saat aplikasi dibuka |
| BK-0009 | Budi, menunggu, belum bayar | Tamu bayar DP atau batal langsung |

## Struktur penting
| Bagian | Lokasi |
|---|---|
| Migration (11 tabel + `batas_bayar`) | `database/migrations` |
| Data contoh | `database/seeders` |
| Aturan reservasi & pembayaran | `app/Services/ReservasiService.php`, `app/Services/PembayaranService.php` |
| Route API / halaman | `routes/api.php` / `routes/web.php` |
| Daftar endpoint | `docs/API-ENDPOINTS.md` |
| Tampilan | `resources/views`, `resources/js/pages` |
| Test | `tests/Feature` |

# Royal Hotel — Sistem Booking Hotel

Tugas kelompok Praktikum Pemrograman 2: sistem reservasi satu hotel dengan Laravel dan MySQL.

**Fitur utama**
- Tamu: daftar akun, cari kamar kosong, booking, bayar DP/pelunasan dengan bukti transfer/QRIS, batalkan reservasi, kuitansi, profil.
- Resepsionis: reservasi & walk-in, verifikasi pembayaran, check-in/check-out, proses pembatalan.
- Admin: semua fitur resepsionis, data master (kamar, tipe kamar, fasilitas), kelola akun petugas, dashboard.
- Aturan bisnis: anti double booking, DP minimal 50% → otomatis terkonfirmasi, batal otomatis bila tidak bayar 24 jam,
  check-in wajib lunas, pembatalan paling lambat H-3.

**Database** (`db_hotel`): `users`, `tamu`, `tipe_kamar`, `kamar`, `fasilitas`, `fasilitas_tipe_kamar`, `reservasi`,
`detail_reservasi`, `pembayaran`, `checkin_checkout`, `pembatalan`.

Cara menjalankan, akun contoh, dan alur lengkap: lihat **[CARA-MENJALANKAN.md](CARA-MENJALANKAN.md)**.
Daftar endpoint API: **[docs/API-ENDPOINTS.md](docs/API-ENDPOINTS.md)**.

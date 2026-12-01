import { initKeluar } from './pages/auth';
import { initGerak } from './lib/gerak';

/**
 * Setiap halaman dimuat secara terpisah (dynamic import),
 * sehingga halaman lain tetap berjalan jika salah satu file bermasalah.
 */
const halaman = {
    landing: () => import('./pages/landing').then((m) => m.initLanding()),
    reservasi: () => import('./pages/reservasi').then((m) => m.initReservasi()),
    tamu: () => import('./pages/tamu').then((m) => m.initTamu()),
    masuk: () => import('./pages/auth').then((m) => m.initMasuk()),
    daftar: () => import('./pages/auth').then((m) => m.initDaftar()),
    'tamu-dashboard': () => import('./pages/tamu-dashboard').then((m) => m.initTamuDashboard()),
    'tamu-profil': () => import('./pages/tamu-profil').then((m) => m.initTamuProfil()),
    'admin-dashboard': () => import('./pages/admin-dashboard').then((m) => m.initAdminDashboard()),
    'admin-pembayaran': () => import('./pages/admin-pembayaran').then((m) => m.initAdminPembayaran()),
    'admin-pembatalan': () => import('./pages/admin-pembatalan').then((m) => m.initAdminPembatalan()),
    'admin-pengguna': () => import('./pages/admin-pengguna').then((m) => m.initAdminPengguna()),
    'admin-data-master': () => import('./pages/admin-data-master').then((m) => m.initAdminDataMaster()),
};

function mulai() {
    initGerak();

    // Jalankan inisialisasi halaman sesuai data-page pada body.
    Promise.resolve()
        .then(() => halaman[document.body.dataset.page]?.())
        .catch((error) => console.error('[Royal Hotel] Gagal memulai halaman:', error));

    // Inisialisasi tombol keluar.
    try {
        initKeluar();
    } catch (error) {
        console.error('[Royal Hotel] initKeluar gagal:', error);
    }

    // Menu publik versi mobile (beranda, masuk, daftar, dashboard tamu).
    const tombolMenu = document.getElementById('tombol-menu');
    const menuMobile = document.getElementById('menu-mobile');

    if (tombolMenu && menuMobile) {
        const atur = (tampil) => {
            menuMobile.hidden = !tampil;
            menuMobile.classList.toggle('hidden', !tampil);
            tombolMenu.setAttribute('aria-expanded', String(tampil));
        };

        tombolMenu.addEventListener('click', () => atur(menuMobile.hidden));
        // Tutup menu setelah memilih link (mis. #tipe-kamar di halaman yang sama).
        menuMobile.addEventListener('click', (event) => {
            if (event.target.closest('a')) atur(false);
        });
    }

    // Menu admin versi mobile.
    const tombolMenuAdmin = document.getElementById('tombol-menu-admin');
    const menuAdmin = document.getElementById('menu-admin-mobile');

    if (tombolMenuAdmin && menuAdmin) {
        const toggle = (tampil) => {
            menuAdmin.hidden = !tampil;
            menuAdmin.classList.toggle('hidden', !tampil);
        };

        tombolMenuAdmin.addEventListener('click', () => toggle(true));
        menuAdmin.addEventListener('click', (event) => {
            if (event.target === menuAdmin) {
                toggle(false);
            }
        });
    }
}

// Jalan baik saat DOM belum siap maupun sudah siap.
document.readyState === 'loading'
    ? document.addEventListener('DOMContentLoaded', mulai)
    : mulai();
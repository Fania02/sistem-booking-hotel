import { api } from '../lib/api';
import { $, bersihkanError, denganLoading, tampilkanError } from '../lib/ui';

/** Setelah login: petugas ke dashboard admin, tamu ke dashboard tamu. */
function arahkanSetelahMasuk(user) {
    location.assign(user.staf ? '/admin/dashboard' : '/tamu/dashboard');
}

function ekstrakUser(res) {
    if (!res || typeof res !== 'object') return null;
    if (res.data?.user && typeof res.data.user === 'object') return res.data.user;
    if (res.user && typeof res.user === 'object') return res.user;
    if (res.data && typeof res.data === 'object' && !Array.isArray(res.data)) return res.data;
    return res;
}

/** Memastikan user sudah login; jika belum (401), arahkan ke halaman masuk. */
export async function wajibLogin(redirectTo = '/masuk') {
    try {
        const res = await api.get('/auth/me');
        const user = ekstrakUser(res);
        if (!user || (!user.id && !user.email && !user.name)) {
            if (typeof window !== 'undefined' && window.location.pathname !== redirectTo) {
                location.assign(redirectTo);
            }
            return null;
        }
        return user;
    } catch (error) {
        if (error?.status === 401 && typeof window !== 'undefined' && window.location.pathname !== redirectTo) {
            location.assign(redirectTo);
        }
        return null;
    }
}

function kirimForm(selector, path) {
    const form = $(selector);
    if (!form) return;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        bersihkanError(form);

        try {
            const { data } = await denganLoading(
                $('button[type="submit"]', form),
                () => api.post(path, Object.fromEntries(new FormData(form)))
            );

            arahkanSetelahMasuk(data);
        } catch (error) {
            tampilkanError(form, error);
        }
    });
}

/** Toggle show/hide password. */
function initPasswordToggle(tombolId, inputId) {
    const tombol = document.getElementById(tombolId);
    const input = document.getElementById(inputId);

    if (!tombol || !input) return;

    tombol.addEventListener('click', () => {
        const tampil = input.type === 'password';

        input.type = tampil ? 'text' : 'password';
        tombol.setAttribute(
            'aria-label',
            tampil ? 'Sembunyikan password' : 'Lihat password'
        );
    });
}

export function initMasuk() {
    kirimForm('#form-masuk', '/auth/login');
    initPasswordToggle('toggle-pw-masuk', 'm-password');
}

export function initDaftar() {
    kirimForm('#form-daftar', '/auth/registrasi');
    initPasswordToggle('toggle-pw-daftar', 'd-password');
}

/** Tombol dengan atribut data-keluar mengakhiri sesi lalu kembali ke beranda. */
export function initKeluar() {
    document.querySelectorAll('[data-keluar]').forEach((tombol) => {
        tombol.addEventListener('click', async () => {
            await api.post('/auth/logout').catch(() => null);
            location.assign('/');
        });
    });
}
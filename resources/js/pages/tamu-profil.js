import { api } from '../lib/api';
import { $, bersihkanError, denganLoading, tampilkanError, toast } from '../lib/ui';

/** Halaman profil tamu: ubah data diri (nama, no. HP, alamat) dan ganti password. */
export async function initTamuProfil() {
    const formProfil = $('#form-profil');
    const formPassword = $('#form-password');

    if (!formProfil || !formPassword) return;

    try {
        const { data } = await api.get('/saya/profil');
        formProfil.elements.namedItem('name').value = data.name ?? '';
        formProfil.no_hp.value = data.no_hp ?? '';
        formProfil.alamat.value = data.alamat ?? '';
        $('#pr-email').value = data.email ?? '';
        $('#pr-nik').value = data.nik ?? '-';
    } catch (error) {
        toast(error.message, 'error');
    }

    formProfil.addEventListener('submit', async (event) => {
        event.preventDefault();
        bersihkanError(formProfil);

        try {
            const hasil = await denganLoading($('button[type="submit"]', formProfil), () =>
                api.put('/saya/profil', {
                    name: formProfil.elements.namedItem('name').value.trim(),
                    no_hp: formProfil.no_hp.value.trim(),
                    alamat: formProfil.alamat.value.trim() || null,
                }),
            );
            toast(hasil.message ?? 'Profil tersimpan.');
        } catch (error) {
            tampilkanError(formProfil, error);
        }
    });

    formPassword.addEventListener('submit', async (event) => {
        event.preventDefault();
        bersihkanError(formPassword);

        try {
            const hasil = await denganLoading($('button[type="submit"]', formPassword), () =>
                api.put('/saya/password', {
                    password_lama: formPassword.password_lama.value,
                    password: formPassword.password.value,
                    password_confirmation: formPassword.password_confirmation.value,
                }),
            );
            formPassword.reset();
            toast(hasil.message ?? 'Password diganti.');
        } catch (error) {
            tampilkanError(formPassword, error);
        }
    });
}

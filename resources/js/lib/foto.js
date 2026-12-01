/**
 * Foto kamar berdasarkan nama tipe, diambil dari config/foto.php (window.FOTO).
 * Selalu mengembalikan { url, cadangan } supaya aman dipakai di <img src> dan data-cadangan.
 * Nama tipe dicocokkan longgar: "Deluxe Room" tetap memakai foto "deluxe".
 */
export function fotoKamar(namaTipe) {
    const daftar = window.FOTO?.kamar ?? {};
    const nama = String(namaTipe ?? '').toLowerCase();
    const kunci = Object.keys(daftar).find((k) => k !== 'default' && nama.includes(k));
    const foto = daftar[nama] ?? (kunci ? daftar[kunci] : daftar.default) ?? '';

    return typeof foto === 'string' ? { url: foto, cadangan: '' } : { url: foto.url ?? '', cadangan: foto.cadangan ?? '' };
}

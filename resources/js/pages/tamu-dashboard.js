import { api } from '../lib/api';
import { escapeHtml, formatRupiah, formatTanggal, formatWaktu, hariIni } from '../lib/format';
import { fotoKamar } from '../lib/foto';
import { segarkanReveal } from '../lib/gerak';
import { $, $$, bersihkanError, denganLoading, tampilkanError, toast } from '../lib/ui';

const WARNA_STATUS = {
    menunggu: 'bg-amber-100 text-amber-800',
    dikonfirmasi: 'bg-sky-100 text-sky-800',
    checkin: 'bg-emerald-100 text-emerald-800',
    selesai: 'bg-stone-200 text-stone-700',
    batal: 'bg-red-100 text-red-700',
};

const WARNA_BAYAR = { belum_bayar: 'bg-red-50 text-red-700', dp: 'bg-amber-100 text-amber-800', lunas: 'bg-emerald-100 text-emerald-800' };

const STATUS_PEMBAYARAN = {
    menunggu_verifikasi: ['Menunggu verifikasi', 'bg-amber-100 text-amber-800'],
    diterima: ['Diterima', 'bg-emerald-100 text-emerald-800'],
    ditolak: ['Ditolak', 'bg-red-100 text-red-700'],
};

const FILTER = {
    semua: () => true,
    aktif: (r) => ['menunggu', 'dikonfirmasi', 'checkin'].includes(r.status.value),
    selesai: (r) => r.status.value === 'selesai',
    batal: (r) => r.status.value === 'batal',
};

// infoBayar: undefined = sedang dimuat, null = gagal dimuat
const state = { daftar: [], filter: 'semua', terpilih: null, infoBayar: undefined };

const nilai = (opsi) => opsi?.value ?? opsi;

/**
 * Menyesuaikan data reservasi dari API (ReservasiResource) dengan yang dipakai tampilan.
 */
function sesuaikan(r) {
    const pembayaran = r.pembayaran ?? [];
    const menungguVerifikasi = pembayaran
        .filter((p) => nilai(p.status) === 'menunggu_verifikasi')
        .reduce((jumlah, p) => jumlah + Number(p.jumlah_bayar), 0);
    const aktif = ['menunggu', 'dikonfirmasi', 'checkin'].includes(r.status.value);
    const sisaBisaDibayar = Math.max(0, Number(r.sisa_tagihan ?? 0) - menungguVerifikasi);
    const sudahDibayar = Number(r.total_dibayar ?? 0);
    const minimalDp = Number(r.minimal_dp ?? 0);
    // Selama belum terkonfirmasi, pembayaran pertama minimal sebesar DP (lihat PembayaranService).
    const kurangDp = r.status.value === 'menunggu' ? Math.max(0, minimalDp - sudahDibayar - menungguVerifikasi) : 0;
    const belumAdaBayar = sudahDibayar === 0 && menungguVerifikasi === 0;
    const batalLangsung = r.status.value === 'menunggu' && belumAdaBayar;
    const lewatBatasBatal = r.batas_pembatalan ? hariIni() > r.batas_pembatalan : false;
    const bisaDibatalkan = ['menunggu', 'dikonfirmasi'].includes(r.status.value) && nilai(r.pembatalan?.status) !== 'diajukan';

    return {
        ...r,
        kamar: (r.kamar ?? []).map((d) => ({ tipe: d.kamar?.tipe_kamar?.nama_tipe, nomor: d.kamar?.nomor_kamar })),
        sudah_dibayar: sudahDibayar,
        kurang_dp: kurangDp,
        batal_langsung: batalLangsung,
        batal_ditutup: bisaDibatalkan && !batalLangsung && lewatBatasBatal,
        menunggu_verifikasi: menungguVerifikasi,
        sisa_bisa_dibayar: sisaBisaDibayar,
        bisa_bayar: aktif && sisaBisaDibayar > 0,
        bisa_batal: bisaDibatalkan && (batalLangsung || !lewatBatasBatal),
    };
}

const tanggalPanjang = (iso) => formatTanggal(iso, { day: '2-digit', month: 'short', year: 'numeric' });

function barisPembayaran(p) {
    const status = nilai(p.status);
    const [label, warna] = STATUS_PEMBAYARAN[status] ?? [p.status?.label ?? status, 'bg-stone-200 text-stone-700'];
    const bukti = [
        p.bukti_bayar_url
            ? `<a href="${escapeHtml(p.bukti_bayar_url)}" target="_blank" rel="noopener" class="font-medium text-emas-tua hover:underline">Lihat bukti</a>`
            : '',
        // Kuitansi hanya tersedia untuk pembayaran yang sudah diterima (lihat KuitansiController)
        status === 'diterima'
            ? `<a href="/kuitansi/${p.id}" target="_blank" rel="noopener" class="font-medium text-emas-tua hover:underline">Kuitansi</a>`
            : '',
    ].join('');

    return `
        <li class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
            <span>${formatRupiah(p.jumlah_bayar)} · <span class="uppercase text-redam">${escapeHtml(p.metode?.label ?? p.metode)}</span> · <span class="text-redam">${formatWaktu(p.tgl_bayar)}</span></span>
            <span class="flex items-center gap-2">${bukti}<span class="badge ${warna}">${label}</span></span>
        </li>
        ${status === 'ditolak' && p.catatan ? `<li class="-mt-1 text-[10px] text-red-600">Catatan petugas: ${escapeHtml(p.catatan)}</li>` : ''}`;
}

function infoPembatalan(p) {
    if (!p) return '';

    const peta = {
        diajukan: ['bg-amber-50 text-amber-800', 'Pengajuan pembatalan menunggu persetujuan petugas.'],
        disetujui: ['bg-stone-100 text-stone-700', `Reservasi dibatalkan.${p.alasan ? ` ${escapeHtml(p.alasan)}` : ''}`],
        ditolak: ['bg-red-50 text-red-700', `Pembatalan ditolak.${p.catatan_petugas ? ` Catatan: ${escapeHtml(p.catatan_petugas)}` : ''}`],
    };
    const [warna, teks] = peta[nilai(p.status)] ?? ['bg-stone-100 text-stone-700', ''];

    return `<p class="mt-3 rounded-lg px-3 py-2 text-[11px] ${warna}">${teks}</p>`;
}

/** Petunjuk langkah berikutnya untuk tamu, sesuai status reservasi & pembayaran. */
function petunjuk(r) {
    const kotak = (warna, teks) => `<p class="mt-3 rounded-lg px-3 py-2 text-[11px] leading-relaxed ${warna}">${teks}</p>`;
    const status = r.status.value;

    if (status === 'menunggu' && r.menunggu_verifikasi > 0 && r.kurang_dp === 0) {
        return kotak('bg-sky-50 text-sky-800', 'Bukti bayar sedang diperiksa resepsionis. Setelah diterima, reservasi otomatis <strong>terkonfirmasi</strong>.');
    }

    if (status === 'menunggu') {
        return kotak('bg-amber-50 text-amber-900',
            `Bayar <strong>DP minimal ${formatRupiah(r.kurang_dp || r.minimal_dp)}</strong> lalu upload buktinya sebelum <strong>${formatWaktu(r.batas_bayar)}</strong>. Lewat batas ini tanpa pembayaran, reservasi batal otomatis.`);
    }

    if (status === 'dikonfirmasi' && r.sisa_tagihan > 0) {
        return kotak('bg-emerald-50 text-emerald-800',
            `Reservasi terkonfirmasi. Sisa ${formatRupiah(r.sisa_tagihan)} dilunasi paling lambat saat check-in (transfer di sini atau tunai di resepsionis).`);
    }

    if (status === 'dikonfirmasi') {
        return kotak('bg-emerald-50 text-emerald-800', 'Reservasi terkonfirmasi dan sudah lunas. Tunjukkan kode booking saat check-in.');
    }

    return '';
}

function kartu(r) {
    const tipe = r.kamar[0]?.tipe;
    const foto = fotoKamar(tipe);
    const chips = r.kamar
        .map((k) => `<span class="chip">${escapeHtml(k.tipe ?? 'Kamar')} · ${escapeHtml(k.nomor ?? '-')}</span>`)
        .join('');
    const aksi = [
        r.bisa_bayar
            ? `<button type="button" class="btn-emas !px-4 !py-2" data-aksi="bayar" data-id="${r.id}">${r.kurang_dp > 0 ? 'Bayar DP' : r.sudah_dibayar > 0 ? 'Bayar pelunasan' : 'Upload bukti bayar'}</button>`
            : '',
        r.bisa_batal
            ? `<button type="button" class="btn-garis !px-4 !py-2" data-aksi="batal" data-id="${r.id}">${r.batal_langsung ? 'Batalkan' : 'Ajukan pembatalan'}</button>`
            : '',
    ].join('');

    return `
        <article class="kartu overflow-hidden md:grid md:grid-cols-[15rem_1fr]" data-tilt data-reveal>
            <div class="h-40 overflow-hidden bg-kopi md:h-full">
                <img src="${escapeHtml(foto.url)}" data-cadangan="${escapeHtml(foto.cadangan)}" alt="Kamar ${escapeHtml(tipe ?? '')}" class="zoom-foto h-full w-full object-cover" loading="lazy">
            </div>
            <div class="p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="judul text-lg">${escapeHtml(r.kode_booking)}</h2>
                    <span class="flex gap-1.5">
                        <span class="badge ${WARNA_STATUS[r.status.value] ?? ''}">${escapeHtml(r.status.label)}</span>
                        <span class="badge ${WARNA_BAYAR[r.status_pembayaran.value] ?? ''}">${escapeHtml(r.status_pembayaran.label)}</span>
                    </span>
                </div>
                <p class="mt-1 text-xs text-redam">${tanggalPanjang(r.tgl_checkin)} – ${tanggalPanjang(r.tgl_checkout)} · ${r.jumlah_malam} malam</p>
                <div class="mt-3 flex flex-wrap gap-1.5">${chips}</div>

                <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold">${formatRupiah(r.total_harga)}</p>
                        <p class="text-[10px] text-redam">Dibayar ${formatRupiah(r.sudah_dibayar)}${r.menunggu_verifikasi > 0 ? ` · ${formatRupiah(r.menunggu_verifikasi)} diverifikasi` : ''}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">${aksi}</div>
                </div>

                ${petunjuk(r)}
                ${r.batal_ditutup ? `<p class="mt-2 text-[10px] text-redam">Pembatalan lewat aplikasi ditutup sejak H-3 (${tanggalPanjang(r.batas_pembatalan)}). Hubungi resepsionis bila perlu.</p>` : ''}
                ${r.pembayaran.length ? `<ul class="mt-4 grid gap-1.5 border-t border-garis pt-3">${r.pembayaran.map(barisPembayaran).join('')}</ul>` : ''}
                ${infoPembatalan(r.pembatalan)}
            </div>
        </article>`;
}

function render() {
    const daftar = state.daftar.filter(FILTER[state.filter]);

    $('#riwayat-daftar').innerHTML = daftar.length
        ? daftar.map(kartu).join('')
        : `<div class="kartu p-10 text-center">
               <p class="judul text-lg">Belum ada booking di sini</p>
               <p class="mt-1 text-xs text-redam">Yuk pilih kamar dan mulai menginap.</p>
               <a href="/#tipe-kamar" class="btn-gelap mt-4">Lihat kamar</a>
           </div>`;

    $('#stat-total').textContent = state.daftar.length;
    $('#stat-aktif').textContent = state.daftar.filter(FILTER.aktif).length;
    $('#stat-verif').textContent = state.daftar.filter((r) => r.menunggu_verifikasi > 0).length;

    $$('[data-filter]').forEach((el) => el.setAttribute('aria-pressed', String(el.dataset.filter === state.filter)));
    segarkanReveal($('#riwayat-daftar'));
}

async function muatRiwayat() {
    state.daftar = (await api.get('/saya/reservasi')).data.map(sesuaikan);
    render();
}

function ringkasan(r) {
    return `<div class="flex items-center justify-between"><span class="judul text-sm">${escapeHtml(r.kode_booking)}</span><span class="font-semibold">${formatRupiah(r.total_harga)}</span></div>
        <p class="mt-1 text-redam">${tanggalPanjang(r.tgl_checkin)} – ${tanggalPanjang(r.tgl_checkout)} · ${r.jumlah_malam} malam</p>`;
}

/** Tampilkan rekening atau QRIS sesuai metode yang dipilih di form bayar. */
function renderTujuanBayar() {
    const wadah = $('#bayar-tujuan');
    const info = state.infoBayar;

    if (info === undefined) {
        wadah.innerHTML = '<div class="h-12 animate-pulse"></div>';

        return;
    }

    if (!info) {
        wadah.innerHTML = '<p class="text-redam">Info rekening belum bisa dimuat. Hubungi resepsionis untuk tujuan pembayaran.</p>';

        return;
    }

    const metode = $('#form-bayar').metode.value;
    const isi = metode === 'qris'
        ? `<p class="eyebrow mb-2">Scan QRIS · ${escapeHtml(info.qris?.nama_merchant ?? '')}</p>
           ${info.qris?.gambar_url ? `<img src="${escapeHtml(info.qris.gambar_url)}" alt="Kode QRIS" class="mx-auto max-h-48 rounded-lg bg-white p-2">` : '<p class="text-redam">Gambar QRIS belum tersedia.</p>'}`
        : `<p class="eyebrow mb-2">Transfer ke rekening</p>
           ${(info.rekening ?? []).map((r) => `
               <div class="flex items-center justify-between gap-2 py-1">
                   <span><span class="font-semibold">${escapeHtml(r.bank)}</span> · <span class="font-mono">${escapeHtml(r.nomor)}</span><br><span class="text-redam">a.n. ${escapeHtml(r.atas_nama)}</span></span>
                   <button type="button" class="btn-garis !px-3 !py-1 text-[10px]" data-salin="${escapeHtml(r.nomor)}">Salin</button>
               </div>`).join('')}`;
    const petunjuk = (info.petunjuk ?? []).length
        ? `<ul class="mt-3 list-disc space-y-0.5 pl-4 text-[10px] text-redam">${info.petunjuk.map((p) => `<li>${escapeHtml(p)}</li>`).join('')}</ul>`
        : '';
    const contoh = info.contoh ? '<p class="mt-2 text-[10px] font-medium text-amber-700">Data rekening & QRIS ini masih contoh (demo).</p>' : '';

    wadah.innerHTML = isi + petunjuk + contoh;
}

async function muatInfoBayar() {
    try {
        state.infoBayar = (await api.get('/info-pembayaran')).data;
    } catch {
        state.infoBayar = null;
    }

    if ($('#modal-bayar').open) {
        renderTujuanBayar();
    }
}

function bukaBayar(r) {
    state.terpilih = r;
    const form = $('#form-bayar');
    form.reset();
    bersihkanError(form);
    $('#bayar-preview').hidden = true;
    $('#bayar-ringkasan').innerHTML = `${ringkasan(r)}
        <p class="mt-2 font-medium text-emas-tua">Sisa tagihan: ${formatRupiah(r.sisa_bisa_dibayar)}</p>
        ${r.kurang_dp > 0 ? `<p class="mt-1 text-redam">Minimal DP: <strong class="text-tinta">${formatRupiah(r.kurang_dp)}</strong> (boleh langsung lunas)</p>` : ''}`;
    // Usulan nominal: DP minimal bila belum terkonfirmasi, selain itu sisa tagihan.
    form.jumlah_bayar.value = Math.ceil(r.kurang_dp > 0 ? r.kurang_dp : r.sisa_bisa_dibayar);
    form.jumlah_bayar.min = Math.ceil(r.kurang_dp > 0 ? r.kurang_dp : 1);
    form.jumlah_bayar.max = Math.round(r.sisa_bisa_dibayar);
    renderTujuanBayar();
    $('#modal-bayar').showModal();
}

function bukaBatal(r) {
    state.terpilih = r;
    const form = $('#form-batal');
    form.reset();
    bersihkanError(form);
    $('#batal-ringkasan').innerHTML = ringkasan(r);
    // Belum ada pembayaran → batal langsung; sudah membayar → diajukan dulu ke petugas.
    $('#batal-judul').textContent = r.batal_langsung ? 'Batalkan reservasi' : 'Ajukan pembatalan';
    $('#batal-kirim').textContent = r.batal_langsung ? 'Batalkan sekarang' : 'Kirim pengajuan';
    $('#batal-catatan').textContent = r.batal_langsung
        ? 'Karena belum ada pembayaran, reservasi langsung dibatalkan dan kamar dilepas.'
        : `Karena sudah ada pembayaran, pembatalan perlu disetujui petugas (paling lambat H-3: ${tanggalPanjang(r.batas_pembatalan)}). Pengembalian dana diurus resepsionis.`;
    $('#modal-batal').showModal();
}

async function kirimBayar(event) {
    event.preventDefault();
    const form = event.currentTarget;
    bersihkanError(form);

    try {
        await denganLoading($('button[type="submit"]', form), () =>
            api.upload(`/saya/reservasi/${state.terpilih.id}/pembayaran`, new FormData(form)),
        );
        await muatRiwayat();
        $('#modal-bayar').close();
        toast('Bukti pembayaran terkirim. Menunggu verifikasi petugas.');
    } catch (error) {
        tampilkanError(form, error);
    }
}

async function kirimBatal(event) {
    event.preventDefault();
    const form = event.currentTarget;
    bersihkanError(form);

    try {
        const hasil = await denganLoading($('button[type="submit"]', form), () =>
            api.post(`/saya/reservasi/${state.terpilih.id}/pembatalan`, Object.fromEntries(new FormData(form))),
        );
        await muatRiwayat();
        $('#modal-batal').close();
        toast(nilai(hasil?.data?.status) === 'disetujui' ? 'Reservasi dibatalkan.' : 'Pengajuan pembatalan terkirim.');
    } catch (error) {
        tampilkanError(form, error);
    }
}

export async function initTamuDashboard() {
    $('#form-bayar').addEventListener('submit', kirimBayar);
    $('#form-batal').addEventListener('submit', kirimBatal);

    $$('[data-tutup]').forEach((el) => el.addEventListener('click', () => el.closest('dialog').close()));

    $('#by-bukti').addEventListener('change', (event) => {
        const berkas = event.target.files[0];
        const gambar = $('#bayar-preview');
        gambar.hidden = !(berkas && berkas.type.startsWith('image/'));

        if (!gambar.hidden) {
            gambar.src = URL.createObjectURL(berkas);
        }
    });

    $('#by-metode').addEventListener('change', renderTujuanBayar);
    $('#bayar-tujuan').addEventListener('click', async (event) => {
        const tombol = event.target.closest('[data-salin]');

        if (!tombol) return;

        try {
            await navigator.clipboard.writeText(tombol.dataset.salin);
            toast('Nomor rekening disalin.');
        } catch {
            toast(`Nomor rekening: ${tombol.dataset.salin}`);
        }
    });
    muatInfoBayar();

    $('#filter-riwayat').addEventListener('click', (event) => {
        const tombol = event.target.closest('[data-filter]');

        if (tombol) {
            state.filter = tombol.dataset.filter;
            render();
        }
    });

    $('#riwayat-daftar').addEventListener('click', (event) => {
        const tombol = event.target.closest('[data-aksi]');
        const reservasi = state.daftar.find((r) => r.id === Number(tombol?.dataset.id));

        if (!reservasi) return;

        tombol.dataset.aksi === 'bayar' ? bukaBayar(reservasi) : bukaBatal(reservasi);
    });

    try {
        await muatRiwayat();

        // Dari halaman booking: /tamu/dashboard?bayar=BK-0007 langsung membuka form bayar.
        const kode = new URLSearchParams(location.search).get('bayar');
        const tujuan = kode && state.daftar.find((r) => r.kode_booking === kode && r.bisa_bayar);

        if (tujuan) {
            bukaBayar(tujuan);
        }
    } catch (error) {
        $('#riwayat-daftar').innerHTML = `<p class="kartu p-5 text-xs text-red-600">Gagal memuat riwayat: ${escapeHtml(error.message)}</p>`;
    }
}

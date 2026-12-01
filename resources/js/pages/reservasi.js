import { api } from '../lib/api';
import { escapeHtml, formatRupiah, formatTanggal, formatWaktu, hariIni, tambahHari } from '../lib/format';
import { $, $$, adalahAdmin, bersihkanError, denganLoading, tampilkanError, toast } from '../lib/ui';

const STATUS = [
    ['', 'Semua'],
    ['menunggu', 'Menunggu'],
    ['dikonfirmasi', 'Dikonfirmasi'],
    ['checkin', 'Check-in'],
    ['selesai', 'Selesai'],
    ['batal', 'Batal'],
];

const WARNA_STATUS = {
    menunggu: 'bg-pasir text-kopi',
    dikonfirmasi: 'bg-emas text-white',
    checkin: 'bg-tinta text-white',
    selesai: 'bg-emerald-100 text-emerald-800',
    batal: 'bg-stone-500 text-white',
};

const WARNA_BAYAR = {
    belum_bayar: 'bg-pasir text-kopi',
    dp: 'border border-emas text-emas-tua',
    lunas: 'bg-emerald-100 text-emerald-800',
};

const state = {
    status: '',
    tab: new URLSearchParams(location.search).get('tab') === 'checkin' ? 'checkin' : 'daftar',
    cari: '',
    halaman: 1,
    meta: null,
    daftar: [],
    terpilih: null, // detail reservasi yang sedang dibuka di panel
};

const badgeStatus = (status) => `<span class="badge ${WARNA_STATUS[status.value] ?? 'bg-pasir'}">${escapeHtml(status.label)}</span>`;
const badgeBayar = (status) => `<span class="badge ${WARNA_BAYAR[status.value] ?? 'bg-pasir'}">${escapeHtml(status.label)}</span>`;
const namaKamar = (r) => r.kamar?.map((d) => `${d.kamar.tipe_kamar?.nama_tipe ?? ''} ${d.kamar.nomor_kamar}`.trim()).join(', ') || '-';
const rentang = (r) => `${formatTanggal(r.tgl_checkin)} – ${formatTanggal(r.tgl_checkout)}`;

/**
 * Simpan tab aktif di URL (?tab=checkin) supaya tetap sama setelah reload,
 * dan sorot menu sidebar yang sesuai ("Reservasi" atau "Check-in & Check-out").
 */
function sinkronkanTabDanMenu() {
    try {
        history.replaceState(null, '', state.tab === 'checkin' ? '?tab=checkin' : location.pathname);
    } catch {
        // abaikan
    }

    const aktif = state.tab === 'checkin' ? 'checkin' : 'reservasi';
    $$('[data-menu]').forEach((link) => {
        const cocok = link.dataset.menu === aktif;
        link.classList.toggle('bg-emas', cocok);
        link.classList.toggle('font-semibold', cocok);
        link.classList.toggle('text-white/70', !cocok);
    });
}

/* ---------- Daftar ---------- */

function renderFilter() {
    $('#filter-status').innerHTML = STATUS.map(
        ([nilai, label]) =>
            `<button type="button" data-status="${nilai}" aria-pressed="${state.status === nilai}" class="chip-pilih !px-4 !py-1.5">${label}</button>`,
    ).join('');
    $$('#tab-reservasi [data-tab]').forEach((tab) => {
        const aktif = tab.dataset.tab === state.tab;
        tab.className = `-mb-px border-b-2 pb-2 ${aktif ? 'border-emas' : 'border-transparent text-redam'}`;
    });
    $('#filter-status').hidden = state.tab === 'checkin';
}

function renderDaftar() {
    const baris = state.daftar;
    $('#kosong-reservasi').hidden = baris.length > 0;

    $('#tabel-reservasi').innerHTML = baris
        .map(
            (r) => `
        <tr class="cursor-pointer hover:bg-krem/60 ${state.terpilih?.id === r.id ? 'bg-krem/80' : ''}" data-buka="${r.id}">
            <td class="px-4 py-3 font-semibold">${escapeHtml(r.kode_booking)}</td>
            <td class="px-3 py-3">${escapeHtml(r.tamu?.nama ?? '-')}</td>
            <td class="px-3 py-3 text-redam">${escapeHtml(namaKamar(r))}</td>
            <td class="px-3 py-3 text-redam">${rentang(r)}</td>
            <td class="px-3 py-3">${formatRupiah(r.total_harga)}</td>
            <td class="px-3 py-3">${badgeBayar(r.status_pembayaran)}</td>
            <td class="px-3 py-3">${badgeStatus(r.status)}</td>
            <td class="px-4 py-3 text-right"><button type="button" class="btn-garis !px-3 !py-1.5" data-aksi="${r.id}" aria-haspopup="menu">Aksi ▾</button></td>
        </tr>`,
        )
        .join('');

    $('#kartu-reservasi').innerHTML = baris
        .map(
            (r) => `
        <article class="kartu p-4" data-buka="${r.id}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold">${escapeHtml(r.kode_booking)}</span>
                ${badgeStatus(r.status)}
            </div>
            <p class="mt-1 text-sm font-medium">${escapeHtml(r.tamu?.nama ?? '-')}</p>
            <p class="text-[11px] text-redam">${escapeHtml(namaKamar(r))}<br>${rentang(r)}</p>
            <div class="mt-3 flex items-center justify-between">
                <div><span class="text-[10px] text-redam">Total</span><p class="text-sm font-semibold">${formatRupiah(r.total_harga)}</p></div>
                <button type="button" class="btn-garis !px-4 !py-1.5" data-aksi="${r.id}">Aksi</button>
            </div>
        </article>`,
        )
        .join('');

    const meta = state.meta;
    $('#info-halaman').textContent = meta ? `Halaman ${meta.current_page} dari ${meta.last_page} · ${meta.total} reservasi` : '';
    $('#halaman-sebelum').disabled = !meta || meta.current_page <= 1;
    $('#halaman-sesudah').disabled = !meta || meta.current_page >= meta.last_page;
    $('#halaman-sebelum').parentElement.hidden = state.tab === 'checkin';
}

async function muatDaftar() {
    try {
        if (state.tab === 'checkin') {
            // Tab check-in/out: tamu yang akan datang (dikonfirmasi), yang sedang menginap (checkin),
            // dan reservasi "menunggu" yang jadwal check-in-nya sudah tiba (mis. tamu walk-in yang baru dibuat).
            const hasil = await Promise.all([
                api.get('/reservasi', { status: 'dikonfirmasi', search: state.cari, per_page: 100 }),
                api.get('/reservasi', { status: 'checkin', search: state.cari, per_page: 100 }),
                api.get('/reservasi', { status: 'menunggu', search: state.cari, sampai: hariIni(), per_page: 100 }),
            ]);
            state.daftar = hasil.flatMap((h) => h.data).sort((a, b) => a.tgl_checkin.localeCompare(b.tgl_checkin));
            state.meta = null;
        } else {
            const json = await api.get('/reservasi', { status: state.status, search: state.cari, page: state.halaman, per_page: 10 });
            state.daftar = json.data;
            state.meta = json.meta;
        }

        renderDaftar();
    } catch (error) {
        toast(error.message, 'error');
    }
}

/* ---------- Panel detail ---------- */

function bukaPanelMobile(tampil) {
    const panel = $('#panel-detail');

    if (window.matchMedia('(min-width: 1280px)').matches) {
        return;
    }

    panel.classList.toggle('hidden', !tampil);
}

function riwayat(r) {
    const butir = [{ judul: 'Reservasi dibuat', isi: `${formatWaktu(r.dibuat_pada)} · ${r.sumber.label}` }];

    if (r.checkin_checkout?.waktu_checkin) {
        butir.push({ judul: 'Check-in', isi: formatWaktu(r.checkin_checkout.waktu_checkin) });
    }

    if (r.checkin_checkout?.waktu_checkout) {
        butir.push({ judul: 'Check-out', isi: formatWaktu(r.checkin_checkout.waktu_checkout) });
    }

    if (r.checkin_checkout?.catatan) {
        butir.push({ judul: 'Catatan', isi: r.checkin_checkout.catatan });
    }

    // Pembatalan terakhir: tampilkan sesuai statusnya (bukan selalu "Dibatalkan").
    const pembatalan = r.pembatalan;
    const statusBatal = pembatalan?.status?.value;

    if (statusBatal === 'disetujui') {
        butir.push({ judul: 'Dibatalkan', isi: `${formatWaktu(pembatalan.tgl_diproses)} · ${pembatalan.alasan}` });
    } else if (statusBatal === 'diajukan') {
        butir.push({ judul: 'Pengajuan pembatalan (menunggu)', isi: pembatalan.alasan });
    } else if (statusBatal === 'ditolak') {
        butir.push({ judul: 'Pengajuan pembatalan ditolak', isi: [pembatalan.alasan, pembatalan.catatan_petugas].filter(Boolean).join(' · ') });
    }

    return butir
        .map(
            (b) => `
        <li class="border-l-2 border-emas/60 pl-3">
            <p class="text-xs font-semibold">${escapeHtml(b.judul)}</p>
            <p class="text-[11px] text-redam">${escapeHtml(b.isi)}</p>
        </li>`,
        )
        .join('');
}

function renderPanel(pilihStatus = null) {
    const r = state.terpilih;
    $('#panel-kosong').hidden = true;
    $('#panel-kode-mobile').textContent = r.kode_booking;

    // Status yang syaratnya belum terpenuhi (mis. check-in sebelum lunas) tampil tapi tidak bisa dipilih.
    const terkunci = r.status_terkunci ?? {};
    const pilihanTerbuka = r.status_berikutnya.filter((s) => !terkunci[s.value]);
    const dipilih = pilihanTerbuka.some((s) => s.value === pilihStatus) ? pilihStatus : pilihanTerbuka[0]?.value;
    const pilihan = r.status_berikutnya
        .map((s) =>
            terkunci[s.value]
                ? `<option value="${s.value}" disabled>${escapeHtml(s.label)} (belum bisa)</option>`
                : `<option value="${s.value}" ${dipilih === s.value ? 'selected' : ''}>${escapeHtml(s.label)}</option>`,
        )
        .join('');
    const infoTerkunci = Object.values(terkunci)
        .map((alasan) => `<p class="rounded-lg bg-amber-50 px-3 py-2 text-[11px] text-amber-900">${escapeHtml(alasan)}</p>`)
        .join('');

    const formStatus = r.status_berikutnya.length
        ? `
        <form id="form-status" class="kartu space-y-3 p-4 xl:bg-transparent xl:p-0 xl:shadow-none" novalidate>
            <p class="text-xs font-semibold">Perbarui status</p>
            ${infoTerkunci}
            <div>
                <label class="label" for="s-status">Status</label>
                <select class="input" id="s-status" name="status">${pilihan}</select>
            </div>
            <div>
                <label class="label" for="s-waktu">Waktu</label>
                <input class="input" type="datetime-local" id="s-waktu" name="waktu">
            </div>
            <div id="blok-alasan" hidden>
                <label class="label" for="s-alasan">Alasan pembatalan</label>
                <textarea class="input" id="s-alasan" name="alasan" rows="2"></textarea>
            </div>
            <div>
                <label class="label" for="s-catatan">Catatan</label>
                <textarea class="input" id="s-catatan" name="catatan" rows="3"></textarea>
            </div>
            <button type="submit" class="btn-emas w-full">Simpan Status</button>
        </form>`
        : `<p class="kartu p-4 text-xs text-redam xl:bg-krem">Reservasi ini sudah <strong>${escapeHtml(r.status.label.toLowerCase())}</strong>, status tidak dapat diubah lagi.</p>`;

    // Pembayaran: daftar + form catat pembayaran langsung oleh petugas (POST /reservasi/{id}/pembayaran).
    const pembayaran = r.pembayaran ?? [];
    const sisa = Number(r.sisa_tagihan ?? 0);
    const bisaCatatBayar = ['menunggu', 'dikonfirmasi', 'checkin'].includes(r.status.value) && sisa > 0;
    const daftarBayar = pembayaran.length
        ? `<ul class="space-y-1.5 text-[11px]">${pembayaran
              .map(
                  (p) => `<li class="flex flex-wrap items-center justify-between gap-2">
                      <span>${formatRupiah(p.jumlah_bayar)} · ${escapeHtml(p.metode?.label ?? '')} · <span class="text-redam">${formatWaktu(p.tgl_bayar)}</span></span>
                      <span class="flex items-center gap-2">
                          ${p.status?.value === 'diterima' ? `<a href="/kuitansi/${p.id}" target="_blank" rel="noopener" class="font-medium text-emas-tua hover:underline">Kuitansi</a>` : ''}
                          <span class="badge">${escapeHtml(p.status?.label ?? '')}</span>
                      </span>
                  </li>`,
              )
              .join('')}</ul>`
        : '<p class="text-[11px] text-redam">Belum ada pembayaran.</p>';
    const kurangDp = r.status.value === 'menunggu' ? Math.max(0, Number(r.minimal_dp ?? 0) - Number(r.total_dibayar ?? 0)) : 0;
    const infoDp = r.status.value === 'menunggu'
        ? `<p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-[11px] leading-relaxed text-amber-900">
               Belum terkonfirmasi. DP minimal <strong>${formatRupiah(kurangDp || r.minimal_dp)}</strong>${r.batas_bayar ? `, batas bayar <strong>${formatWaktu(r.batas_bayar)}</strong>` : ''}.
               Setelah DP tercatat/diterima, reservasi otomatis terkonfirmasi.</p>`
        : r.status.value === 'dikonfirmasi' && sisa > 0
          ? `<p class="mt-2 rounded-lg bg-sky-50 px-3 py-2 text-[11px] text-sky-900">Sisa ${formatRupiah(sisa)} harus lunas sebelum check-in.</p>`
          : '';
    const formBayar = bisaCatatBayar
        ? `<form id="form-catat-bayar" class="mt-3 grid gap-2 border-t border-garis pt-3" novalidate>
               <p class="text-xs font-semibold">Catat pembayaran di meja resepsionis</p>
               <div class="grid grid-cols-2 gap-2">
                   <div><label class="label" for="cb-jumlah">Jumlah (Rp)</label><input class="input" id="cb-jumlah" name="jumlah_bayar" type="number" min="${Math.ceil(kurangDp || 1)}" value="${Math.round(sisa)}"></div>
                   <div><label class="label" for="cb-metode">Metode</label>
                       <select class="input" id="cb-metode" name="metode"><option value="tunai">Tunai</option><option value="transfer">Transfer</option><option value="qris">QRIS</option></select>
                   </div>
               </div>
               <div><label class="label" for="cb-catatan">Catatan (opsional)</label><input class="input" id="cb-catatan" name="catatan" maxlength="255"></div>
               <button type="submit" class="btn-gelap w-full">Simpan pembayaran</button>
           </form>`
        : '';
    const blokBayar = `
        <div class="kartu p-4 xl:bg-transparent xl:p-0 xl:shadow-none">
            <div class="mb-2 flex items-center justify-between">
                <p class="eyebrow">Pembayaran</p>
                ${badgeBayar(r.status_pembayaran)}
            </div>
            <p class="mb-2 text-[11px] text-redam">Dibayar ${formatRupiah(r.total_dibayar ?? 0)} · Sisa ${formatRupiah(sisa)}</p>
            ${daftarBayar}
            ${infoDp}
            ${formBayar}
        </div>`;

    $('#panel-isi').hidden = false;
    $('#panel-isi').innerHTML = `
        <div class="hidden xl:block">
            <p class="eyebrow">Detail reservasi</p>
            <h2 class="judul mt-1 text-2xl">${escapeHtml(r.kode_booking)}</h2>
        </div>

        <div class="kartu space-y-1 p-4 text-xs xl:bg-krem xl:shadow-none">
            <div class="flex items-center justify-between"><span class="judul text-sm">${escapeHtml(namaKamar(r))}</span>${badgeStatus(r.status)}</div>
            <p class="text-redam">${escapeHtml(r.tamu?.nama ?? '-')} · ${escapeHtml(r.tamu?.no_hp ?? '')}</p>
            <div class="flex items-center justify-between text-redam"><span>${rentang(r)} · ${r.jumlah_malam} malam</span><span class="font-semibold text-tinta">${formatRupiah(r.total_harga)}</span></div>
        </div>

        ${formStatus}

        ${blokBayar}

        <div class="kartu p-4 xl:bg-transparent xl:p-0 xl:shadow-none">
            <p class="eyebrow mb-3">Riwayat check-in &amp; check-out</p>
            <ul class="space-y-3">${riwayat(r)}</ul>
        </div>`;

    const form = $('#form-status');

    if (form) {
        const ubahAlasan = () => ($('#blok-alasan').hidden = form.status.value !== 'batal');
        form.status.addEventListener('change', ubahAlasan);
        ubahAlasan();
        form.addEventListener('submit', kirimStatus);
    }

    $('#form-catat-bayar')?.addEventListener('submit', kirimPembayaran);

    renderDaftar();
}

async function kirimPembayaran(event) {
    event.preventDefault();

    const form = event.currentTarget;
    bersihkanError(form);

    const data = {
        jumlah_bayar: form.jumlah_bayar.value === '' ? null : Number(form.jumlah_bayar.value),
        metode: form.metode.value,
        catatan: form.catatan.value.trim() || undefined,
    };

    try {
        await denganLoading($('button[type="submit"]', form), () => api.post(`/reservasi/${state.terpilih.id}/pembayaran`, data));
        const statusLama = state.terpilih.status.value;
        state.terpilih = (await api.get(`/reservasi/${state.terpilih.id}`)).data;
        toast(
            statusLama === 'menunggu' && state.terpilih.status.value === 'dikonfirmasi'
                ? `Pembayaran tercatat. ${state.terpilih.kode_booking} otomatis terkonfirmasi.`
                : `Pembayaran ${formatRupiah(data.jumlah_bayar)} untuk ${state.terpilih.kode_booking} tercatat.`,
        );
        renderPanel();
        muatDaftar();
    } catch (error) {
        tampilkanError(form, error);
    }
}

async function bukaDetail(id, pilihStatus = null) {
    try {
        state.terpilih = (await api.get(`/reservasi/${id}`)).data;
        renderPanel(pilihStatus);
        bukaPanelMobile(true);
    } catch (error) {
        toast(error.message, 'error');
    }
}

async function kirimStatus(event) {
    event.preventDefault();

    const form = event.currentTarget;
    bersihkanError(form);

    const data = Object.fromEntries(new FormData(form));
    Object.keys(data).forEach((kunci) => data[kunci] === '' && delete data[kunci]);

    try {
        state.terpilih = (
            await denganLoading($('button[type="submit"]', form), () => api.post(`/reservasi/${state.terpilih.id}/status`, data))
        ).data;
        toast(`Status ${state.terpilih.kode_booking} menjadi ${state.terpilih.status.label}.`);
        renderPanel();
        muatDaftar();
    } catch (error) {
        tampilkanError(form, error);
    }
}

/* ---------- Menu aksi ---------- */

function bukaMenuAksi(id, tombol) {
    const r = state.daftar.find((item) => item.id === Number(id));
    const bisaBatal = r.status_berikutnya.some((s) => s.value === 'batal');
    const butir = [
        ['detail', 'Lihat detail'],
        ...(r.status_berikutnya.length ? [['status', 'Perbarui status']] : []),
        ...(bisaBatal ? [['batal', 'Batalkan reservasi']] : []),
        // Hapus reservasi khusus admin (DELETE /reservasi/{id} ditolak untuk resepsionis).
        ...(r.status.value === 'batal' && adalahAdmin() ? [['hapus', 'Hapus reservasi']] : []),
    ];

    const menu = $('#menu-aksi');
    menu.innerHTML = `
        <p class="mb-2 px-2 text-[11px] text-redam md:hidden">${escapeHtml(r.kode_booking)} · ${escapeHtml(r.tamu?.nama ?? '')}</p>
        ${butir
            .map(
                ([kunci, label]) =>
                    `<button type="button" role="menuitem" data-pilih="${kunci}" data-id="${r.id}" class="block w-full rounded-lg px-3 py-2.5 text-left text-xs transition hover:bg-pasir ${kunci === 'hapus' || kunci === 'batal' ? 'text-red-700' : ''}">${label}</button>`,
            )
            .join('')}`;

    const latar = $('#menu-aksi-latar');
    latar.hidden = false;

    if (window.matchMedia('(min-width: 768px)').matches) {
        const kotak = tombol.getBoundingClientRect();
        menu.style.top = `${Math.min(kotak.bottom + 4, window.innerHeight - menu.offsetHeight - 8)}px`;
        menu.style.left = `${Math.max(8, kotak.right - menu.offsetWidth)}px`;
    } else {
        menu.removeAttribute('style');
    }
}

const tutupMenuAksi = () => ($('#menu-aksi-latar').hidden = true);

async function jalankanAksi(kunci, id) {
    tutupMenuAksi();

    if (kunci === 'detail') {
        return bukaDetail(id);
    }

    if (kunci === 'status') {
        return bukaDetail(id);
    }

    if (kunci === 'batal') {
        return bukaDetail(id, 'batal');
    }

    if (kunci === 'hapus' && window.confirm('Hapus reservasi ini secara permanen?')) {
        try {
            await api.delete(`/reservasi/${id}`);
            toast('Reservasi dihapus.');

            if (state.terpilih?.id === Number(id)) {
                state.terpilih = null;
                $('#panel-isi').hidden = true;
                $('#panel-kosong').hidden = false;
                bukaPanelMobile(false);
            }

            muatDaftar();
        } catch (error) {
            toast(error.message, 'error');
        }
    }
}

/* ---------- Reservasi baru ---------- */

const barui = { kamarTerpilih: new Set() };

async function muatKamarKosong() {
    const form = $('#form-baru');
    const { tgl_checkin, tgl_checkout } = form;
    const wadah = $('#baru-kamar');
    barui.kamarTerpilih.clear();

    if (!tgl_checkin.value || !tgl_checkout.value || tgl_checkout.value <= tgl_checkin.value) {
        wadah.textContent = 'Pilih tanggal check-in dan check-out yang valid.';

        return;
    }

    try {
        const { data } = await api.get('/kamar/tersedia', { tgl_checkin: tgl_checkin.value, tgl_checkout: tgl_checkout.value });
        wadah.innerHTML = data.length
            ? data
                  .map(
                      (k) =>
                          `<button type="button" class="chip-pilih" aria-pressed="false" data-kamar="${k.id}">${escapeHtml(k.nomor_kamar)} · ${escapeHtml(k.tipe_kamar?.nama_tipe ?? '')}</button>`,
                  )
                  .join('')
            : 'Tidak ada kamar kosong pada tanggal tersebut.';
    } catch (error) {
        wadah.textContent = error.message;
    }
}

async function bukaFormBaru() {
    const form = $('#form-baru');
    form.reset();
    bersihkanError(form);
    form.tgl_checkin.min = hariIni();
    form.tgl_checkin.value = hariIni();
    form.tgl_checkout.value = tambahHari(hariIni(), 1);
    $('#modal-baru').showModal();

    try {
        const { data } = await api.get('/tamu', { per_page: 100 });
        form.tamu_id.innerHTML =
            '<option value="">Pilih tamu…</option>' +
            data.map((t) => `<option value="${t.id}">${escapeHtml(t.nama)} · ${escapeHtml(t.nik)}</option>`).join('');
    } catch (error) {
        toast(error.message, 'error');
    }

    muatKamarKosong();
}

async function simpanBaru(event) {
    event.preventDefault();

    const form = event.currentTarget;
    bersihkanError(form);

    const payload = {
        tamu_id: form.tamu_id.value ? Number(form.tamu_id.value) : null,
        tgl_checkin: form.tgl_checkin.value,
        tgl_checkout: form.tgl_checkout.value,
        sumber: form.sumber.value,
        kamar_ids: [...barui.kamarTerpilih],
    };

    try {
        const { data } = await denganLoading($('button[type="submit"]', form), () => api.post('/reservasi', payload));
        $('#modal-baru').close();
        toast(`Reservasi ${data.kode_booking} dibuat. Catat pembayaran (min. DP) untuk mengonfirmasinya.`);
        state.status = '';
        state.halaman = 1;
        renderFilter();
        muatDaftar();
        // Langsung buka detailnya supaya petugas bisa mencatat pembayaran walk-in.
        bukaDetail(data.id);
    } catch (error) {
        tampilkanError(form, error);
    }
}

/* ---------- Init ---------- */

export function initReservasi() {
    renderFilter();
    muatDaftar();

    $('#filter-status').addEventListener('click', (event) => {
        const tombol = event.target.closest('[data-status]');

        if (tombol) {
            state.status = tombol.dataset.status;
            state.halaman = 1;
            renderFilter();
            muatDaftar();
        }
    });

    $('#tab-reservasi').addEventListener('click', (event) => {
        const tab = event.target.closest('[data-tab]');

        if (tab) {
            state.tab = tab.dataset.tab;
            state.halaman = 1;
            sinkronkanTabDanMenu();
            renderFilter();
            muatDaftar();
        }
    });

    let jeda;
    $('#cari-reservasi').addEventListener('input', (event) => {
        clearTimeout(jeda);
        jeda = setTimeout(() => {
            state.cari = event.target.value.trim();
            state.halaman = 1;
            muatDaftar();
        }, 300);
    });

    $('#halaman-sebelum').addEventListener('click', () => {
        state.halaman -= 1;
        muatDaftar();
    });
    $('#halaman-sesudah').addEventListener('click', () => {
        state.halaman += 1;
        muatDaftar();
    });

    document.addEventListener('click', (event) => {
        const aksi = event.target.closest('[data-aksi]');

        if (aksi) {
            event.stopPropagation();

            return bukaMenuAksi(aksi.dataset.aksi, aksi);
        }

        const pilih = event.target.closest('[data-pilih]');

        if (pilih) {
            return jalankanAksi(pilih.dataset.pilih, pilih.dataset.id);
        }

        if (event.target.id === 'menu-aksi-latar') {
            return tutupMenuAksi();
        }

        const baris = event.target.closest('[data-buka]');

        if (baris && !event.target.closest('button')) {
            bukaDetail(baris.dataset.buka);
        }
    });

    $('#panel-kembali').addEventListener('click', () => bukaPanelMobile(false));
    $('#tombol-baru').addEventListener('click', bukaFormBaru);
    $('#form-baru').addEventListener('submit', simpanBaru);
    $('#form-baru').tgl_checkin.addEventListener('change', muatKamarKosong);
    $('#form-baru').tgl_checkout.addEventListener('change', muatKamarKosong);
    $('#baru-kamar').addEventListener('click', (event) => {
        const chip = event.target.closest('[data-kamar]');

        if (!chip) {
            return;
        }

        const id = Number(chip.dataset.kamar);
        const dipilih = !barui.kamarTerpilih.has(id);
        dipilih ? barui.kamarTerpilih.add(id) : barui.kamarTerpilih.delete(id);
        chip.setAttribute('aria-pressed', String(dipilih));
    });
    $$('#modal-baru [data-tutup]').forEach((el) => el.addEventListener('click', () => $('#modal-baru').close()));
}
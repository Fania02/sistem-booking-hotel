import { api } from '../lib/api';
import { escapeHtml, formatRupiah } from '../lib/format';
import { $, $$, bersihkanError, denganLoading, tampilkanError, toast } from '../lib/ui';

/**
 * Halaman admin "Data Master": kelola kamar, tipe kamar, dan fasilitas.
 * Semua data diambil & disimpan lewat API v1 (/kamar, /tipe-kamar, /fasilitas).
 */
const state = { tab: 'kamar', kamar: [], tipe: [], fasilitas: [], terpilih: null };
let timerCari;

const JUDUL = { kamar: 'kamar', tipe: 'tipe kamar', fasilitas: 'fasilitas' };
const WARNA_STATUS = { tersedia: 'bg-emerald-100 text-emerald-800', perbaikan: 'bg-amber-100 text-amber-800' };

const tombolAksi = (id) => `
    <div class="flex items-center gap-2">
        <button type="button" class="btn-garis !px-3 !py-1.5" data-ubah="${id}">Ubah</button>
        <button type="button" class="btn-garis !px-3 !py-1.5 !text-red-700" data-hapus="${id}">Hapus</button>
    </div>`;

const barisKamar = (k) => `
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 transition hover:bg-krem/60">
        <div class="min-w-0">
            <p class="text-sm font-semibold">Kamar ${escapeHtml(k.nomor_kamar)} <span class="text-[11px] font-normal text-redam">· lantai ${k.lantai}</span></p>
            <p class="truncate text-[11px] text-redam">${escapeHtml(k.tipe_kamar?.nama_tipe ?? '-')}${k.tipe_kamar ? ` · ${formatRupiah(k.tipe_kamar.harga_per_malam)}/malam` : ''}</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="badge ${WARNA_STATUS[k.status.value] ?? ''}">${escapeHtml(k.status.label)}</span>
            ${tombolAksi(k.id)}
        </div>
    </div>`;

const barisTipe = (t) => `
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 transition hover:bg-krem/60">
        <div class="min-w-0">
            <p class="text-sm font-semibold">${escapeHtml(t.nama_tipe)} <span class="text-[11px] font-normal text-redam">· ${t.kapasitas} orang</span></p>
            <p class="text-[11px] text-redam">${formatRupiah(t.harga_per_malam)}/malam${t.fasilitas?.length ? ` · ${t.fasilitas.map((f) => escapeHtml(f.nama)).join(', ')}` : ''}</p>
        </div>
        ${tombolAksi(t.id)}
    </div>`;

const barisFasilitas = (f) => `
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 transition hover:bg-krem/60">
        <div class="min-w-0">
            <p class="text-sm font-semibold">${escapeHtml(f.nama)}</p>
            <p class="text-[11px] text-redam">Dipakai ${f.jumlah_tipe_kamar ?? 0} tipe kamar</p>
        </div>
        ${tombolAksi(f.id)}
    </div>`;

function render() {
    const daftar = state[state.tab];
    const pembuat = { kamar: barisKamar, tipe: barisTipe, fasilitas: barisFasilitas }[state.tab];

    $('#daftar').innerHTML = daftar.length
        ? daftar.map(pembuat).join('')
        : `<p class="p-8 text-center text-xs text-redam">Belum ada data ${JUDUL[state.tab]}.</p>`;
}

function isiPilihanTipe() {
    const opsi = state.tipe.map((t) => `<option value="${t.id}">${escapeHtml(t.nama_tipe)}</option>`).join('');
    const filter = $('#filter-tipe');
    const nilai = filter.value;
    filter.innerHTML = `<option value="">Semua tipe</option>${opsi}`;
    filter.value = nilai;
    $('#dm-tipe').innerHTML = opsi;
}

async function muatReferensi() {
    const [tipe, fasilitas] = await Promise.all([api.get('/tipe-kamar'), api.get('/fasilitas')]);
    state.tipe = tipe.data;
    state.fasilitas = fasilitas.data;
    isiPilihanTipe();
}

async function muatKamar() {
    const hasil = await api.get('/kamar', {
        search: $('#cari-kamar').value,
        tipe_kamar_id: $('#filter-tipe').value,
        status: $('#filter-status').value,
        per_page: 100,
    });
    state.kamar = hasil.data;
}

async function muat() {
    try {
        await muatReferensi();

        if (state.tab === 'kamar') {
            await muatKamar();
        }

        render();
    } catch (error) {
        $('#daftar').innerHTML = `<p class="p-5 text-xs text-red-600">Gagal memuat: ${escapeHtml(error.message)}</p>`;
    }
}

function gantiTab(tab) {
    state.tab = tab;
    $$('[data-tab]').forEach((el) => el.classList.toggle('!bg-tinta', el.dataset.tab === tab));
    $$('[data-tab]').forEach((el) => el.classList.toggle('!text-white', el.dataset.tab === tab));
    $('#filter-kamar').classList.toggle('hidden', tab !== 'kamar');
    $('#tombol-baru').textContent = `+ Tambah ${JUDUL[tab]}`;
    $('#daftar').innerHTML = '<div class="h-24 animate-pulse"></div>';

    try {
        history.replaceState(null, '', `?tab=${tab}`);
    } catch {
        // abaikan
    }

    muat();
}

function buka(data = null) {
    state.terpilih = data;
    const form = $('#form-master');
    form.reset();
    bersihkanError(form);

    $$('[data-bagian]', form).forEach((el) => {
        el.hidden = el.dataset.bagian !== state.tab;
    });
    $('#dm-eyebrow').textContent = JUDUL[state.tab];
    $('#dm-judul').textContent = data ? `Ubah ${JUDUL[state.tab]}` : `Tambah ${JUDUL[state.tab]}`;

    if (state.tab === 'kamar') {
        if (!state.tipe.length) {
            toast('Tambahkan tipe kamar terlebih dahulu.', 'error');

            return;
        }

        form.nomor_kamar.value = data?.nomor_kamar ?? '';
        form.tipe_kamar_id.value = data?.tipe_kamar_id ?? state.tipe[0].id;
        form.lantai.value = data?.lantai ?? 1;
        form.status.value = data?.status.value ?? 'tersedia';
    }

    if (state.tab === 'tipe') {
        form.nama_tipe.value = data?.nama_tipe ?? '';
        form.harga_per_malam.value = data?.harga_per_malam ?? '';
        form.kapasitas.value = data?.kapasitas ?? 2;
        form.deskripsi.value = data?.deskripsi ?? '';
        const dipilih = new Set((data?.fasilitas ?? []).map((f) => f.id));
        $('#dm-fasilitas').innerHTML = state.fasilitas.length
            ? state.fasilitas.map((f) => `
                <label class="flex cursor-pointer items-center gap-1.5 rounded-full border border-garis bg-white px-3 py-1.5 text-xs">
                    <input type="checkbox" value="${f.id}" ${dipilih.has(f.id) ? 'checked' : ''}> ${escapeHtml(f.nama)}
                </label>`).join('')
            : '<p class="text-[11px] text-redam">Belum ada fasilitas. Tambahkan di tab Fasilitas.</p>';
    }

    if (state.tab === 'fasilitas') {
        form.nama.value = data?.nama ?? '';
    }

    $('#modal-master').showModal();
}

function ambilData(form) {
    if (state.tab === 'kamar') {
        return {
            nomor_kamar: form.nomor_kamar.value.trim(),
            tipe_kamar_id: Number(form.tipe_kamar_id.value),
            lantai: form.lantai.value === '' ? null : Number(form.lantai.value),
            status: form.status.value,
        };
    }

    if (state.tab === 'tipe') {
        return {
            nama_tipe: form.nama_tipe.value.trim(),
            harga_per_malam: form.harga_per_malam.value === '' ? null : Number(form.harga_per_malam.value),
            kapasitas: form.kapasitas.value === '' ? null : Number(form.kapasitas.value),
            deskripsi: form.deskripsi.value.trim() || null,
            fasilitas_ids: $$('#dm-fasilitas input:checked').map((el) => Number(el.value)),
        };
    }

    return { nama: form.nama.value.trim() };
}

const ENDPOINT = { kamar: '/kamar', tipe: '/tipe-kamar', fasilitas: '/fasilitas' };

async function simpan(event) {
    event.preventDefault();
    const form = event.currentTarget;
    bersihkanError(form);
    const data = ambilData(form);
    const url = ENDPOINT[state.tab];

    try {
        await denganLoading($('button[type="submit"]', form), () =>
            state.terpilih ? api.put(`${url}/${state.terpilih.id}`, data) : api.post(url, data),
        );
        $('#modal-master').close();
        toast(state.terpilih ? 'Data diperbarui.' : 'Data ditambahkan.');
        muat();
    } catch (error) {
        tampilkanError(form, error);
    }
}

async function hapus(id) {
    const item = state[state.tab].find((x) => x.id === id);
    const nama = item?.nomor_kamar ? `kamar ${item.nomor_kamar}` : (item?.nama_tipe ?? item?.nama ?? '');

    if (!item || !confirm(`Hapus ${nama}? Tindakan ini tidak bisa dibatalkan.`)) {
        return;
    }

    try {
        await api.delete(`${ENDPOINT[state.tab]}/${id}`);
        toast('Data dihapus.');
        muat();
    } catch (error) {
        toast(error.message, 'error');
    }
}

export function initAdminDataMaster() {
    $$('[data-tab]').forEach((el) => el.addEventListener('click', () => gantiTab(el.dataset.tab)));
    $('#tombol-baru').addEventListener('click', () => buka());
    $('#form-master').addEventListener('submit', simpan);
    $$('[data-tutup]').forEach((el) => el.addEventListener('click', () => el.closest('dialog').close()));

    $('#cari-kamar').addEventListener('input', () => {
        clearTimeout(timerCari);
        timerCari = setTimeout(muat, 300);
    });
    $('#filter-tipe').addEventListener('change', muat);
    $('#filter-status').addEventListener('change', muat);

    $('#daftar').addEventListener('click', (e) => {
        const ubah = e.target.closest('[data-ubah]');
        const tombolHapus = e.target.closest('[data-hapus]');

        if (ubah) buka(state[state.tab].find((x) => x.id === Number(ubah.dataset.ubah)));
        if (tombolHapus) hapus(Number(tombolHapus.dataset.hapus));
    });

    const tabAwal = new URLSearchParams(location.search).get('tab');
    gantiTab(['kamar', 'tipe', 'fasilitas'].includes(tabAwal) ? tabAwal : 'kamar');
}

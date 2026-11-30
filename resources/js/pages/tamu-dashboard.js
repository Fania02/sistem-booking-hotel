import { api } from '../lib/api';
import { escapeHtml, formatRupiah, formatTanggal, formatWaktu } from '../lib/format';
import { segarkanReveal } from '../lib/gerak';
import { $, $$, bersihkanError, denganLoading, tampilkanError, toast } from '../lib/ui';
import { wajibLogin } from './auth';

const STATUS_BADGE = {
  menunggu_pembayaran: { label: 'Menunggu Pembayaran', cls: 'badge--menunggu' },
  menunggu_verifikasi: { label: 'Menunggu Verifikasi', cls: 'badge--menunggu' },
  terkonfirmasi: { label: 'Terkonfirmasi', cls: 'badge--terkonfirmasi' },
  checkin: { label: 'Check-in', cls: 'badge--checkin' },
  selesai: { label: 'Selesai', cls: 'badge--selesai' },
  dibatalkan: { label: 'Dibatalkan', cls: 'badge--dibatalkan' },
};

const STATUS_BAYAR = {
  belum_bayar: 'Belum Bayar',
  menunggu_verifikasi: 'Menunggu Verifikasi',
  lunas: 'Lunas',
  gagal: 'Gagal / Ditolak',
  dikembalikan: 'Dikembalikan (Refund)',
};

function ambilDaftarReservasi(res) {
  if (Array.isArray(res)) return res;
  if (Array.isArray(res?.data)) return res.data;
  if (Array.isArray(res?.data?.data)) return res.data.data;
  if (Array.isArray(res?.reservasi)) return res.reservasi;
  return [];
}

function ambilDataReservasi(res) {
  if (res && typeof res === 'object') {
    if (res.data && typeof res.data === 'object' && !Array.isArray(res.data)) {
      return res.data.reservasi || res.data;
    }
    if (res.reservasi && typeof res.reservasi === 'object') {
      return res.reservasi;
    }
  }
  return res || {};
}

function ambilDaftarPembayaran(r) {
  if (Array.isArray(r?.pembayaran)) return r.pembayaran;
  if (Array.isArray(r?.payments)) return r.payments;
  if (r?.pembayaran && typeof r.pembayaran === 'object') return [r.pembayaran];
  return [];
}

function ambilTotalBayar(r) {
  const raw =
    r?.total_bayar ??
    r?.total_harga ??
    r?.total ??
    r?.grand_total ??
    r?.harga_total ??
    0;
  const num = Number(raw);
  return Number.isFinite(num) ? num : 0;
}

function ambilSisaBayar(r, totalBayar) {
  const raw = r?.sisa_bayar ?? r?.sisa_pembayaran;
  if (raw !== undefined && raw !== null && raw !== '') {
    const num = Number(raw);
    if (Number.isFinite(num)) return Math.max(0, num);
  }

  const sudahLunas = ambilDaftarPembayaran(r).reduce((acc, p) => {
    const st = String(p?.status || '').toLowerCase();
    if (st === 'lunas' || st === 'terverifikasi' || st === 'verified' || st === 'paid') {
      const jumlah = Number(p?.jumlah_bayar ?? p?.jumlah ?? p?.nominal ?? 0);
      return acc + (Number.isFinite(jumlah) ? jumlah : 0);
    }
    return acc;
  }, 0);

  return Math.max(0, totalBayar - sudahLunas);
}

function ambilTipeKamarLabel(r) {
  return (
    r?.tipe_kamar?.nama_tipe ||
    r?.kamar?.tipe_kamar?.nama_tipe ||
    r?.kamar?.tipe ||
    r?.tipe_kamar ||
    'Kamar'
  );
}

function ambilNomorKamarLabel(r) {
  return (
    r?.kamar?.nomor_kamar ||
    r?.nomor_kamar ||
    (r?.kamar_id ? `Kamar #${r.kamar_id}` : 'Akan ditentukan petugas')
  );
}

function renderKartu(r) {
  const id = r?.id ?? r?.reservasi_id;
  const kode = r?.kode_booking || r?.kode || `RSV-${id}`;
  const statusKey = String(r?.status || 'menunggu_pembayaran').toLowerCase();
  const st = STATUS_BADGE[statusKey] || {
    label: statusKey.replaceAll('_', ' '),
    cls: 'badge--menunggu',
  };

  const totalBayar = ambilTotalBayar(r);
  const sisaBayar = ambilSisaBayar(r, totalBayar);
  const bisaBayar =
    (statusKey === 'menunggu_pembayaran' || statusKey === 'menunggu_verifikasi' || sisaBayar > 0) &&
    statusKey !== 'dibatalkan' &&
    statusKey !== 'selesai';
  const bisaBatal =
    statusKey !== 'dibatalkan' && statusKey !== 'selesai' && statusKey !== 'checkin';

  const checkIn = r?.tanggal_checkin || r?.check_in || r?.tgl_checkin;
  const checkOut = r?.tanggal_checkout || r?.check_out || r?.tgl_checkout;
  const malam = r?.jumlah_malam || r?.malam || '';
  const tamuCount = r?.jumlah_tamu || r?.tamu || '';

  return `
    <article class="rsv-card" data-id="${escapeHtml(String(id))}">
      <div class="rsv-card__top">
        <div>
          <div class="rsv-card__kode">${escapeHtml(String(kode))}</div>
          <div class="rsv-card__kamar">
            ${escapeHtml(String(ambilTipeKamarLabel(r)))} • ${escapeHtml(String(ambilNomorKamarLabel(r)))}
          </div>
        </div>
        <span class="badge ${st.cls}">${escapeHtml(st.label)}</span>
      </div>

      <div class="rsv-card__meta">
        <div>
          <span>Check-in</span>
          <strong>${escapeHtml(formatTanggal(checkIn))}</strong>
        </div>
        <div>
          <span>Check-out</span>
          <strong>${escapeHtml(formatTanggal(checkOut))}</strong>
        </div>
        <div>
          <span>Durasi & Tamu</span>
          <strong>
            ${malam ? `${escapeHtml(String(malam))} malam` : '-'}
            ${tamuCount ? ` • ${escapeHtml(String(tamuCount))} tamu` : ''}
          </strong>
        </div>
        <div>
          <span>Total Biaya</span>
          <strong>${escapeHtml(formatRupiah(totalBayar))}</strong>
        </div>
      </div>

      ${
        sisaBayar > 0 && statusKey !== 'dibatalkan'
          ? `<p class="rsv-card__sisa">Sisa tagihan: <strong>${escapeHtml(formatRupiah(sisaBayar))}</strong></p>`
          : ''
      }

      ${
        r?.alasan_pembatalan
          ? `<p class="rsv-card__catatan">Catatan pembatalan: ${escapeHtml(String(r.alasan_pembatalan))}</p>`
          : ''
      }

      <div class="rsv-card__aksi">
        <button type="button" class="btn btn--ghost btn--sm" data-aksi="detail" data-id="${escapeHtml(String(id))}">
          Lihat Detail
        </button>
        ${
          bisaBayar
            ? `<button type="button" class="btn btn--primer btn--sm" data-aksi="bayar" data-id="${escapeHtml(String(id))}" data-sisa="${escapeHtml(String(sisaBayar))}">
                 Upload Bukti Bayar
               </button>`
            : ''
        }
        ${
          bisaBatal
            ? `<button type="button" class="btn btn--bahaya-outline btn--sm" data-aksi="batal" data-id="${escapeHtml(String(id))}">
                 Ajukan Pembatalan
               </button>`
            : ''
        }
      </div>
    </article>
  `;
}

function renderDetailHTML(r) {
  const id = r?.id ?? r?.reservasi_id;
  const kode = r?.kode_booking || r?.kode || `RSV-${id}`;
  const statusKey = String(r?.status || 'menunggu_pembayaran').toLowerCase();
  const st = STATUS_BADGE[statusKey] || {
    label: statusKey.replaceAll('_', ' '),
    cls: 'badge--menunggu',
  };
  const totalBayar = ambilTotalBayar(r);
  const sisaBayar = ambilSisaBayar(r, totalBayar);
  const riwayatBayar = ambilDaftarPembayaran(r);

  const pembayaranRows = riwayatBayar.length
    ? riwayatBayar
        .map((p) => {
          const stBayar = String(p?.status || 'menunggu_verifikasi').toLowerCase();
          const labelBayar = STATUS_BAYAR[stBayar] || stBayar.replaceAll('_', ' ');
          const nominal = Number(p?.jumlah_bayar ?? p?.jumlah ?? p?.nominal ?? 0);
          const metode = String(p?.metode_pembayaran || p?.metode || '-').toUpperCase();
          const waktu = p?.tanggal_bayar || p?.created_at || '';
          const buktiUrl = p?.bukti_pembayaran_url || p?.bukti_url || '';

          return `
            <div class="detail-bayar-item">
              <div>
                <strong>${escapeHtml(formatRupiah(Number.isFinite(nominal) ? nominal : 0))}</strong>
                <span> • ${escapeHtml(metode)} • ${escapeHtml(labelBayar)}</span>
                ${waktu ? `<div class="muted">${escapeHtml(formatTanggal(waktu))} ${escapeHtml(formatWaktu(waktu))}</div>` : ''}
                ${p?.catatan_verifikasi ? `<div class="muted">Catatan: ${escapeHtml(String(p.catatan_verifikasi))}</div>` : ''}
              </div>
              ${
                buktiUrl
                  ? `<a href="${escapeHtml(String(buktiUrl))}" target="_blank" rel="noopener" class="btn btn--ghost btn--sm">Lihat Bukti</a>`
                  : ''
              }
            </div>
          `;
        })
        .join('')
    : '<p class="muted">Belum ada riwayat pembayaran tercatat.</p>';

  return `
    <div class="detail-grid">
      <div><strong>Kode Booking:</strong> ${escapeHtml(String(kode))}</div>
      <div><strong>Status:</strong> <span class="badge ${st.cls}">${escapeHtml(st.label)}</span></div>
      <div><strong>Tipe Kamar:</strong> ${escapeHtml(String(ambilTipeKamarLabel(r)))}</div>
      <div><strong>Nomor Kamar:</strong> ${escapeHtml(String(ambilNomorKamarLabel(r)))}</div>
      <div><strong>Check-in:</strong> ${escapeHtml(formatTanggal(r?.tanggal_checkin || r?.check_in))}</div>
      <div><strong>Check-out:</strong> ${escapeHtml(formatTanggal(r?.tanggal_checkout || r?.check_out))}</div>
      <div><strong>Total Biaya:</strong> ${escapeHtml(formatRupiah(totalBayar))}</div>
      <div><strong>Sisa Tagihan:</strong> ${escapeHtml(formatRupiah(sisaBayar))}</div>
    </div>
    ${
      r?.catatan_khusus || r?.catatan
        ? `<p class="detail-catatan"><strong>Catatan Tamu:</strong> ${escapeHtml(String(r.catatan_khusus || r.catatan))}</p>`
        : ''
    }
    <div class="detail-bayar">
      <h4>Riwayat Pembayaran</h4>
      ${pembayaranRows}
    </div>
  `;
}

export async function initTamuDashboard() {
  const user = await wajibLogin();
  if (!user) return;

  const sapaan = $('#sapaan-tamu');
  if (sapaan) {
    sapaan.textContent = `Halo, ${user.name || 'Tamu'} — kelola reservasi, bukti pembayaran, dan pengajuan pembatalan Anda di sini.`;
  }

  const wadah = $('#daftar-reservasi-saya');
  const kosong = $('#kosong-reservasi');
  const filterStatus = $('#filter-status-reservasi');

  const modalDetail = $('#modal-detail');
  const isiDetail = $('#isi-detail-reservasi');

  const modalBayar = $('#modal-bukti-bayar');
  const formBayar = $('#form-bukti-bayar');
  const inputBayarReservasiId = $('#bukti-reservasi-id');
  const inputBayarJumlah = $('#bukti-jumlah');
  const inputBayarMetode = $('#bukti-metode');
  const inputBayarFile = $('#bukti-file');

  const modalBatal = $('#modal-pembatalan');
  const formBatal = $('#form-pembatalan');
  const inputBatalReservasiId = $('#batal-reservasi-id');
  const inputBatalAlasan = $('#batal-alasan');

  let semuaReservasi = [];

  function bukaModal(el) {
    if (!el) return;
    el.classList.add('aktif');
    el.removeAttribute('hidden');
  }

  function tutupModal(el) {
    if (!el) return;
    el.classList.remove('aktif');
    el.setAttribute('hidden', '');
  }

  $$('[data-tutup-modal]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-tutup-modal');
      if (targetId) {
        tutupModal($(`#${targetId}`));
      } else {
        tutupModal(btn.closest('.modal'));
      }
    });
  });

  function renderDaftar() {
    if (!wadah) return;

    const statusDipilih = filterStatus ? filterStatus.value : 'semua';
    const dataTersaring =
      !statusDipilih || statusDipilih === 'semua'
        ? semuaReservasi
        : semuaReservasi.filter(
            (item) => String(item?.status || '').toLowerCase() === statusDipilih.toLowerCase()
          );

    if (!dataTersaring.length) {
      wadah.innerHTML = '';
      if (kosong) kosong.hidden = false;
      segarkanReveal();
      return;
    }

    if (kosong) kosong.hidden = true;
    wadah.innerHTML = dataTersaring.map(renderKartu).join('');
    segarkanReveal();
  }

  async function muatRiwayat() {
    if (!wadah) return;

    wadah.innerHTML = '<div class="skeleton-card">Memuat riwayat reservasi Anda...</div>';
    if (kosong) kosong.hidden = true;

    try {
      const res = await api.get('/saya/reservasi');
      semuaReservasi = ambilDaftarReservasi(res);
      renderDaftar();
    } catch (err) {
      wadah.innerHTML = '';
      if (kosong) kosong.hidden = true;
      toast(err.message || 'Gagal memuat riwayat reservasi.', 'galat');
    }
  }

  if (filterStatus) {
    filterStatus.addEventListener('change', renderDaftar);
  }

  if (wadah) {
    wadah.addEventListener('click', async (e) => {
      const btn = e.target.closest('button[data-aksi]');
      if (!btn) return;

      const aksi = btn.getAttribute('data-aksi');
      const id = btn.getAttribute('data-id');
      if (!id) return;

      if (aksi === 'detail') {
        if (!isiDetail || !modalDetail) return;
        isiDetail.innerHTML = '<p class="muted">Memuat detail reservasi...</p>';
        bukaModal(modalDetail);

        try {
          const res = await api.get(`/saya/reservasi/${encodeURIComponent(id)}`);
          isiDetail.innerHTML = renderDetailHTML(ambilDataReservasi(res));
        } catch (err) {
          isiDetail.innerHTML = `<p class="teks-galat">${escapeHtml(err.message || 'Gagal memuat detail reservasi.')}</p>`;
        }
        return;
      }

      if (aksi === 'bayar') {
        if (!formBayar || !modalBayar) return;
        bersihkanError(formBayar);
        formBayar.reset();

        if (inputBayarReservasiId) inputBayarReservasiId.value = id;

        const sisaAttr = Number(btn.getAttribute('data-sisa'));
        if (inputBayarJumlah && Number.isFinite(sisaAttr) && sisaAttr > 0) {
          inputBayarJumlah.value = String(Math.round(sisaAttr));
        }

        bukaModal(modalBayar);
        return;
      }

      if (aksi === 'batal') {
        if (!formBatal || !modalBatal) return;
        bersihkanError(formBatal);
        formBatal.reset();

        if (inputBatalReservasiId) inputBatalReservasiId.value = id;
        bukaModal(modalBatal);
      }
    });
  }

  if (formBayar) {
    formBayar.addEventListener('submit', async (e) => {
      e.preventDefault();
      bersihkanError(formBayar);

      const id = inputBayarReservasiId?.value;
      const jumlahRaw = Number(inputBayarJumlah?.value);
      const metode = String(inputBayarMetode?.value || '').toLowerCase();
      const file = inputBayarFile?.files?.[0];

      if (!id) {
        tampilkanError(formBayar, { _umum: ['ID reservasi tidak ditemukan.'] });
        return;
      }

      if (!Number.isFinite(jumlahRaw) || jumlahRaw <= 0) {
        tampilkanError(formBayar, { jumlah_bayar: ['Nominal pembayaran wajib diisi lebih dari 0.'] });
        return;
      }

      if (metode !== 'transfer' && metode !== 'qris') {
        tampilkanError(formBayar, { metode_pembayaran: ['Pilih metode pembayaran transfer atau QRIS.'] });
        return;
      }

      if (!file) {
        tampilkanError(formBayar, { bukti_bayar: ['Silakan pilih file bukti pembayaran terlebih dahulu.'] });
        return;
      }

      const payload = new FormData();
      payload.append('jumlah_bayar', String(Math.round(jumlahRaw)));
      payload.append('metode_pembayaran', metode);
      payload.append('bukti_bayar', file);

      try {
        await denganLoading($('button[type="submit"]', formBayar), () =>
          api.post(`/saya/reservasi/${encodeURIComponent(id)}/pembayaran`, payload)
        );
        tutupModal(modalBayar);
        toast('Bukti pembayaran berhasil dikirim dan menunggu verifikasi petugas.', 'sukses');
        await muatRiwayat();
      } catch (err) {
        if (err.status === 422 && err.errors) {
          tampilkanError(formBayar, err.errors);
        } else {
          toast(err.message || 'Gagal mengunggah bukti pembayaran.', 'galat');
        }
      }
    });
  }

  if (formBatal) {
    formBatal.addEventListener('submit', async (e) => {
      e.preventDefault();
      bersihkanError(formBatal);

      const id = inputBatalReservasiId?.value;
      const alasan = String(inputBatalAlasan?.value || '').trim();

      if (!id) {
        tampilkanError(formBatal, { _umum: ['ID reservasi tidak ditemukan.'] });
        return;
      }

      if (!alasan) {
        tampilkanError(formBatal, { alasan_pembatalan: ['Alasan pembatalan wajib diisi.'] });
        return;
      }

      try {
        await denganLoading($('button[type="submit"]', formBatal), () =>
          api.post(`/saya/reservasi/${encodeURIComponent(id)}/pembatalan`, {
            alasan_pembatalan: alasan,
            alasan,
          })
        );
        tutupModal(modalBatal);
        toast('Pengajuan pembatalan berhasil dikirim.', 'sukses');
        await muatRiwayat();
      } catch (err) {
        if (err.status === 422 && err.errors) {
          tampilkanError(formBatal, err.errors);
        } else {
          toast(err.message || 'Gagal mengajukan pembatalan.', 'galat');
        }
      }
    });
  }

  await muatRiwayat();
}
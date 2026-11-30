@php
    $rupiah = fn ($nilai) => 'Rp '.number_format((float) $nilai, 0, ',', '.');
    $malam = $reservasi->jumlahMalam();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kuitansi {{ $nomor }} – Royal Hotel</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f4f1ec; color: #1f2937; font: 14px/1.5 system-ui, -apple-system, "Segoe UI", sans-serif; }
        .lembar { max-width: 760px; margin: 32px auto; background: #fff; padding: 40px 44px; border-radius: 12px; box-shadow: 0 2px 12px rgba(0, 0, 0, .06); }
        .kepala { display: flex; justify-content: space-between; gap: 24px; border-bottom: 2px solid #1f2937; padding-bottom: 16px; }
        .hotel { font-size: 22px; font-weight: 700; margin: 0; }
        .kecil { color: #6b7280; font-size: 12px; margin: 2px 0 0; }
        .judul { text-align: right; }
        .judul h1 { margin: 0; font-size: 24px; letter-spacing: .12em; }
        .lunas { display: inline-block; margin-top: 6px; padding: 2px 10px; border: 2px solid #15803d; color: #15803d; border-radius: 6px; font-weight: 700; font-size: 12px; letter-spacing: .08em; }
        .info { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 32px; margin: 20px 0; }
        .info dt { color: #6b7280; font-size: 12px; }
        .info dd { margin: 0 0 6px; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; margin: 8px 0 20px; }
        th, td { padding: 8px 6px; border-bottom: 1px solid #e5e7eb; text-align: left; }
        th { font-size: 12px; color: #6b7280; font-weight: 600; }
        .angka { text-align: right; white-space: nowrap; }
        .ringkasan { margin-left: auto; width: 320px; }
        .ringkasan td { border: none; padding: 4px 6px; }
        .ringkasan .utama td { border-top: 2px solid #1f2937; font-weight: 700; font-size: 16px; padding-top: 8px; }
        .kaki { margin-top: 28px; padding-top: 12px; border-top: 1px dashed #d1d5db; color: #6b7280; font-size: 12px; }
        .aksi { text-align: center; margin: 0 0 32px; }
        .aksi button { background: #1f2937; color: #fff; border: 0; padding: 10px 20px; border-radius: 8px; font-size: 14px; cursor: pointer; }
        @media print {
            body { background: #fff; }
            .lembar { margin: 0; box-shadow: none; border-radius: 0; padding: 0; }
            .aksi { display: none; }
        }
    </style>
</head>
<body>
    <main class="lembar">
        <header class="kepala">
            <div>
                <p class="hotel">Royal Hotel</p>
                <p class="kecil">{{ config('kontak.alamat') }}</p>
                <p class="kecil">{{ config('kontak.telepon') }} · {{ config('kontak.email') }}</p>
            </div>
            <div class="judul">
                <h1>KUITANSI</h1>
                <p class="kecil">No. {{ $nomor }}</p>
                <span class="lunas">DITERIMA</span>
            </div>
        </header>

        <dl class="info">
            <div>
                <dt>Diterima dari</dt>
                <dd>{{ $reservasi->tamu?->nama ?? '-' }}</dd>
                <dt>No. HP</dt>
                <dd>{{ $reservasi->tamu?->no_hp ?? '-' }}</dd>
            </div>
            <div>
                <dt>Kode booking</dt>
                <dd>{{ $reservasi->kode_booking }}</dd>
                <dt>Tanggal bayar</dt>
                <dd>{{ $pembayaran->tgl_bayar?->format('d-m-Y H:i') ?? '-' }}</dd>
                <dt>Metode</dt>
                <dd>{{ $pembayaran->metode->label() }}</dd>
            </div>
        </dl>

        <p class="kecil">
            Menginap {{ $reservasi->tgl_checkin->format('d-m-Y') }} s.d. {{ $reservasi->tgl_checkout->format('d-m-Y') }}
            ({{ $malam }} malam)
        </p>
        <table>
            <thead>
                <tr>
                    <th>Kamar</th>
                    <th>Tipe</th>
                    <th class="angka">Harga/malam</th>
                    <th class="angka">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reservasi->detail as $item)
                    <tr>
                        <td>{{ $item->kamar?->nomor_kamar ?? '-' }}</td>
                        <td>{{ $item->kamar?->tipeKamar?->nama_tipe ?? '-' }}</td>
                        <td class="angka">{{ $rupiah($item->harga_per_malam) }}</td>
                        <td class="angka">{{ $rupiah($item->subtotal ?? $item->harga_per_malam * $malam) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">-</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <table class="ringkasan">
            <tr>
                <td>Total tagihan</td>
                <td class="angka">{{ $rupiah($reservasi->total_harga) }}</td>
            </tr>
            <tr>
                <td>Total sudah diterima</td>
                <td class="angka">{{ $rupiah($totalDiterima) }}</td>
            </tr>
            <tr>
                <td>Sisa tagihan</td>
                <td class="angka">{{ $rupiah($sisa) }}</td>
            </tr>
            <tr class="utama">
                <td>Dibayar pada kuitansi ini</td>
                <td class="angka">{{ $rupiah($pembayaran->jumlah_bayar) }}</td>
            </tr>
        </table>

        <p>Status pembayaran reservasi: <strong>{{ $reservasi->status_pembayaran->label() }}</strong></p>
        @if ($pembayaran->catatan)
            <p class="kecil">Catatan: {{ $pembayaran->catatan }}</p>
        @endif

        <footer class="kaki">
            Diverifikasi oleh {{ $pembayaran->verifikator?->name ?? 'petugas' }}.
            Kuitansi ini dibuat otomatis oleh sistem Royal Hotel dan sah tanpa tanda tangan.
        </footer>
    </main>

    <div class="aksi">
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>
</body>
</html>

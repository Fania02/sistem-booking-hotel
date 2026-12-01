<?php

namespace App\Services;

use App\Enums\StatusPembayaran;
use App\Enums\StatusReservasi;
use App\Enums\StatusVerifikasi;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PembayaranService
{
    /**
     * Mencatat pembayaran. Pembayaran dari petugas langsung diterima; dari tamu menunggu verifikasi.
     *
     * @param  array{jumlah_bayar: numeric, metode: string, tgl_bayar?: string|null, catatan?: string|null, bukti_bayar?: UploadedFile|null}  $data
     */
    public function catat(Reservasi $reservasi, array $data, User $pencatat): Pembayaran
    {
        return DB::transaction(function () use ($reservasi, $data, $pencatat): Pembayaran {
            $reservasi = Reservasi::query()->lockForUpdate()->findOrFail($reservasi->getKey());

            if (! $reservasi->status->bisaDiubah()) {
                throw ValidationException::withMessages([
                    'status' => "Reservasi berstatus {$reservasi->status->label()} tidak dapat menerima pembayaran.",
                ]);
            }

            $jumlah = round((float) $data['jumlah_bayar'], 2);
            $olehPetugas = $pencatat->adalahStaf();

            // Untuk kiriman tamu, bukti yang masih menunggu verifikasi ikut dihitung,
            // supaya dua bukti berturut-turut tidak melebihi tagihan (lalu gagal saat diverifikasi).
            $this->pastikanTidakMelebihiTagihan($reservasi, $jumlah, hitungMenunggu: ! $olehPetugas);
            $this->pastikanMemenuhiDp($reservasi, $jumlah);
            $bukti = $data['bukti_bayar'] ?? null;

            $pembayaran = $reservasi->pembayaran()->create([
                'jumlah_bayar' => $jumlah,
                'metode' => $data['metode'],
                'bukti_bayar' => $bukti instanceof UploadedFile ? $bukti->store('bukti-bayar', 'public') : null,
                'tgl_bayar' => $data['tgl_bayar'] ?? now(),
                'status' => $olehPetugas ? StatusVerifikasi::Diterima : StatusVerifikasi::MenungguVerifikasi,
                'diverifikasi_oleh' => $olehPetugas ? $pencatat->getKey() : null,
                'catatan' => $data['catatan'] ?? null,
            ]);

            if ($olehPetugas) {
                $this->sinkronkanStatus($reservasi);
            }

            return $pembayaran;
        });
    }

    /**
     * Menerima atau menolak pembayaran yang menunggu verifikasi.
     */
    public function verifikasi(Pembayaran $pembayaran, StatusVerifikasi $tujuan, User $petugas, ?string $catatan = null): Pembayaran
    {
        if ($tujuan === StatusVerifikasi::MenungguVerifikasi) {
            throw ValidationException::withMessages(['status' => 'Pilih diterima atau ditolak.']);
        }

        return DB::transaction(function () use ($pembayaran, $tujuan, $petugas, $catatan): Pembayaran {
            $pembayaran = Pembayaran::query()->lockForUpdate()->findOrFail($pembayaran->getKey());

            if ($pembayaran->status !== StatusVerifikasi::MenungguVerifikasi) {
                throw ValidationException::withMessages(['status' => 'Pembayaran ini sudah diverifikasi.']);
            }

            $reservasi = Reservasi::query()->lockForUpdate()->findOrFail($pembayaran->reservasi_id);

            if ($tujuan === StatusVerifikasi::Diterima) {
                $this->pastikanTidakMelebihiTagihan($reservasi, (float) $pembayaran->jumlah_bayar);
            }

            $pembayaran->update([
                'status' => $tujuan,
                'diverifikasi_oleh' => $petugas->getKey(),
                'catatan' => $catatan ?? $pembayaran->catatan,
            ]);

            $this->sinkronkanStatus($reservasi);

            return $pembayaran;
        });
    }

    public function totalDiterima(Reservasi $reservasi): float
    {
        return round((float) $reservasi->pembayaran()->where('status', StatusVerifikasi::Diterima->value)->sum('jumlah_bayar'), 2);
    }

    public function sisaTagihan(Reservasi $reservasi): float
    {
        return max(0.0, round((float) $reservasi->total_harga - $this->totalDiterima($reservasi), 2));
    }

    /**
     * Menyelaraskan status pembayaran reservasi: belum bayar, DP, atau lunas.
     * Reservasi yang masih menunggu otomatis terkonfirmasi begitu DP minimal diterima.
     */
    public function sinkronkanStatus(Reservasi $reservasi): void
    {
        $dibayar = $this->totalDiterima($reservasi);

        $reservasi->status_pembayaran = match (true) {
            $dibayar <= 0 => StatusPembayaran::BelumBayar,
            $dibayar >= (float) $reservasi->total_harga => StatusPembayaran::Lunas,
            default => StatusPembayaran::Dp,
        };

        if ($reservasi->status === StatusReservasi::Menunggu
            && $reservasi->status_pembayaran !== StatusPembayaran::BelumBayar
            && $dibayar >= $reservasi->minimalDp()) {
            $reservasi->status = StatusReservasi::Dikonfirmasi;
        }

        $reservasi->save();
    }

    /**
     * Selama reservasi belum terkonfirmasi, pembayaran pertama minimal sebesar DP
     * (bukti yang sedang menunggu verifikasi ikut dihitung).
     */
    private function pastikanMemenuhiDp(Reservasi $reservasi, float $jumlah): void
    {
        if ($reservasi->status !== StatusReservasi::Menunggu) {
            return;
        }

        $sudah = (float) $reservasi->pembayaran()
            ->whereIn('status', [StatusVerifikasi::Diterima->value, StatusVerifikasi::MenungguVerifikasi->value])
            ->sum('jumlah_bayar');
        $minimal = $reservasi->minimalDp();

        if ($sudah + $jumlah < $minimal) {
            $persen = (int) config('pembayaran.minimal_dp_persen', 50);
            $format = number_format($minimal - $sudah, 0, ',', '.');

            throw ValidationException::withMessages([
                'jumlah_bayar' => "Pembayaran pertama minimal DP {$persen}% (Rp{$format}).",
            ]);
        }
    }

    private function pastikanTidakMelebihiTagihan(Reservasi $reservasi, float $jumlah, bool $hitungMenunggu = false): void
    {
        $sisa = $this->sisaTagihan($reservasi);

        if ($hitungMenunggu) {
            $menunggu = (float) $reservasi->pembayaran()->where('status', StatusVerifikasi::MenungguVerifikasi->value)->sum('jumlah_bayar');
            $sisa = max(0.0, round($sisa - $menunggu, 2));
        }

        if ($jumlah > $sisa) {
            $format = number_format($sisa, 0, ',', '.');

            throw ValidationException::withMessages([
                'jumlah_bayar' => "Jumlah melebihi sisa tagihan (Rp{$format}).",
            ]);
        }
    }
}

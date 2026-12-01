<dialog id="modal-booking" class="m-auto w-[min(32rem,calc(100%-2rem))] rounded-3xl bg-krem p-0 text-tinta backdrop:bg-tinta/60">
    {{-- Langkah 1: isi data --}}
    <form id="form-booking" class="p-6" novalidate>
        <div class="flex items-start justify-between">
            <div>
                <p class="eyebrow">Pemesanan</p>
                <h2 class="judul mt-1 text-2xl" id="booking-judul">Data tamu</h2>
            </div>
            <button type="button" data-tutup class="text-redam hover:text-tinta" aria-label="Tutup">✕</button>
        </div>

        <div class="mt-4 rounded-xl bg-white p-4 text-xs" id="booking-ringkasan"></div>

        {{-- Data pemesan diambil otomatis dari akun yang login (lihat BookingController) --}}
        @auth
            @php($tamu = auth()->user()->tamu)
            <div class="mt-4 rounded-xl border border-garis bg-white/60 p-4 text-xs">
                <p class="eyebrow mb-2">Dipesan atas nama</p>
                <p class="font-semibold">{{ $tamu?->nama ?? auth()->user()->name }}</p>
                <p class="mt-0.5 text-redam">{{ auth()->user()->email }}@if ($tamu?->no_hp) · {{ $tamu->no_hp }}@endif</p>
                <p class="mt-2 text-[11px] text-redam">Data pemesan mengikuti akun kamu. Pembayaran dilakukan setelah pesanan dibuat, lewat halaman Riwayat Saya.</p>
            </div>
        @endauth
        {{-- Field tersembunyi hanya sebagai tempat menampilkan pesan error validasi dari server --}}
        <input type="hidden" name="kamar_ids">
        <input type="hidden" name="tgl_checkin">
        <input type="hidden" name="tgl_checkout">

        <div class="mt-5 flex gap-2">
            <button type="submit" class="btn-emas flex-1">Konfirmasi Pesanan</button>
            <button type="button" data-tutup class="btn-garis">Batal</button>
        </div>
    </form>

    {{-- Langkah 2: berhasil --}}
    <div id="booking-sukses" class="p-8 text-center" hidden>
        <div class="mx-auto grid size-12 place-items-center rounded-full bg-emas text-xl text-white">✓</div>
        <h2 class="judul mt-4 text-2xl">Pesanan diterima</h2>
        <p class="mt-1 text-xs text-redam">Simpan kode booking ini dan tunjukkan saat check-in.</p>
        <p class="judul mt-4 text-3xl text-emas-tua" id="booking-kode"></p>
        <p class="mt-1 text-xs text-redam" id="booking-total"></p>
        <div class="mt-4 rounded-xl bg-white p-4 text-left text-xs leading-relaxed">
            <p class="font-medium text-tinta">Langkah berikutnya</p>
            <ol class="mt-1 list-decimal space-y-0.5 pl-4 text-redam">
                <li>Bayar <strong class="text-tinta">DP minimal <span id="booking-dp"></span></strong> (atau langsung lunas) lewat transfer/QRIS.</li>
                <li>Upload bukti bayar di halaman Riwayat Saya sebelum <strong class="text-tinta" id="booking-batas"></strong>.</li>
                <li>Setelah DP diterima resepsionis, reservasi <strong class="text-tinta">otomatis terkonfirmasi</strong>.</li>
            </ol>
            <p class="mt-2 text-[11px] text-redam">Lewat batas waktu tanpa pembayaran, reservasi batal otomatis dan kamar dilepas.</p>
        </div>
        <div class="mt-6 flex justify-center gap-2">
            <a href="{{ url('/tamu/dashboard') }}" class="btn-emas" id="booking-bayar">Bayar sekarang</a>
            <button type="button" data-tutup class="btn-garis">Tutup</button>
        </div>
    </div>
</dialog>

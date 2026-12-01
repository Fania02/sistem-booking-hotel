@extends('layouts.publik')

@section('title', 'Profil Saya · Royal Hotel')
@section('page', 'tamu-profil')

@section('content')
<div class="mx-auto max-w-4xl px-5 py-8 md:py-10">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="eyebrow">Akun</p>
            <h1 class="judul mt-1 text-3xl">Profil Saya</h1>
            <p class="mt-1 text-xs text-redam">Data ini dipakai pada reservasi dan kuitansi kamu.</p>
        </div>
        <a href="{{ url('/tamu/dashboard') }}" class="btn-garis">← Riwayat Saya</a>
    </div>

    <div class="mt-6 grid gap-5 md:grid-cols-2">
        <form id="form-profil" class="kartu grid gap-3 p-6" novalidate>
            <h2 class="judul text-lg">Data diri</h2>
            <div>
                <label class="label" for="pr-nama">Nama lengkap</label>
                <input class="input" id="pr-nama" name="name" autocomplete="name">
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="label" for="pr-email">Email (untuk login)</label>
                    <input class="input bg-pasir/40" id="pr-email" disabled>
                </div>
                <div>
                    <label class="label" for="pr-nik">NIK</label>
                    <input class="input bg-pasir/40" id="pr-nik" disabled>
                </div>
            </div>
            <div>
                <label class="label" for="pr-hp">No. HP</label>
                <input class="input" id="pr-hp" name="no_hp" inputmode="tel" autocomplete="tel">
            </div>
            <div>
                <label class="label" for="pr-alamat">Alamat</label>
                <textarea class="input" id="pr-alamat" name="alamat" rows="3"></textarea>
            </div>
            <p class="text-[11px] text-redam">Email dan NIK tidak bisa diubah sendiri. Hubungi resepsionis bila ada kesalahan.</p>
            <button type="submit" class="btn-emas justify-self-start">Simpan Profil</button>
        </form>

        <form id="form-password" class="kartu grid content-start gap-3 p-6" novalidate>
            <h2 class="judul text-lg">Ganti password</h2>
            <div>
                <label class="label" for="pw-lama">Password lama</label>
                <input class="input" id="pw-lama" name="password_lama" type="password" autocomplete="current-password">
            </div>
            <div>
                <label class="label" for="pw-baru">Password baru (min. 8 karakter)</label>
                <input class="input" id="pw-baru" name="password" type="password" autocomplete="new-password">
            </div>
            <div>
                <label class="label" for="pw-ulang">Ulangi password baru</label>
                <input class="input" id="pw-ulang" name="password_confirmation" type="password" autocomplete="new-password">
            </div>
            <button type="submit" class="btn-gelap justify-self-start">Ganti Password</button>
        </form>
    </div>
</div>
@endsection

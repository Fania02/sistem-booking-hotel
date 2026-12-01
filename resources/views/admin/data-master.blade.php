@extends('layouts.admin', ['menuAktif' => 'data-master'])

@section('title', 'Data Master')
@section('judul-mobile', 'Data Master')
@section('page', 'admin-data-master')

@section('content')
<section class="px-4 pb-24 pt-4 lg:px-8 lg:pt-8">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="eyebrow">Master data</p>
            <h1 class="judul mt-1 text-2xl lg:text-3xl">Kamar, tipe kamar &amp; fasilitas</h1>
            <p class="mt-1 text-xs text-redam">Data di halaman ini dipakai landing page, form booking, dan reservasi.</p>
        </div>
        <button type="button" id="tombol-baru" class="btn-gelap">+ Tambah</button>
    </div>

    <div class="mt-5 flex flex-wrap gap-2" role="tablist">
        <button type="button" class="btn-garis" data-tab="kamar">Kamar</button>
        <button type="button" class="btn-garis" data-tab="tipe">Tipe kamar</button>
        <button type="button" class="btn-garis" data-tab="fasilitas">Fasilitas</button>
    </div>

    <div id="filter-kamar" class="mt-4 flex flex-wrap gap-3">
        <input id="cari-kamar" class="input max-w-xs" placeholder="Cari nomor kamar">
        <select id="filter-tipe" class="input max-w-[12rem]"><option value="">Semua tipe</option></select>
        <select id="filter-status" class="input max-w-[11rem]">
            <option value="">Semua status</option>
            <option value="tersedia">Tersedia</option>
            <option value="perbaikan">Perbaikan</option>
        </select>
    </div>

    <div id="daftar" class="kartu mt-4 divide-y divide-garis"><div class="h-24 animate-pulse"></div></div>
</section>
@endsection

@push('modal')
<dialog id="modal-master" class="m-auto w-[min(32rem,calc(100%-2rem))] rounded-3xl bg-krem p-0 text-tinta backdrop:bg-tinta/60">
    <form id="form-master" class="p-6" novalidate>
        <div class="flex items-start justify-between">
            <div><p class="eyebrow" id="dm-eyebrow">Data</p><h2 class="judul mt-1 text-2xl" id="dm-judul">Tambah</h2></div>
            <button type="button" data-tutup class="text-redam hover:text-tinta" aria-label="Tutup">✕</button>
        </div>

        {{-- Field kamar --}}
        <div class="mt-4 grid gap-3" data-bagian="kamar">
            <div><label class="label" for="dm-nomor">Nomor kamar</label><input class="input" id="dm-nomor" name="nomor_kamar" maxlength="10"></div>
            <div><label class="label" for="dm-tipe">Tipe kamar</label><select class="input" id="dm-tipe" name="tipe_kamar_id"></select></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label" for="dm-lantai">Lantai</label><input class="input" id="dm-lantai" name="lantai" type="number" min="0" max="100"></div>
                <div>
                    <label class="label" for="dm-status">Status</label>
                    <select class="input" id="dm-status" name="status">
                        <option value="tersedia">Tersedia</option>
                        <option value="perbaikan">Perbaikan</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- Field tipe kamar --}}
        <div class="mt-4 grid gap-3" data-bagian="tipe">
            <div><label class="label" for="dm-nama-tipe">Nama tipe</label><input class="input" id="dm-nama-tipe" name="nama_tipe" maxlength="50"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label" for="dm-harga">Harga per malam (Rp)</label><input class="input" id="dm-harga" name="harga_per_malam" type="number" min="0"></div>
                <div><label class="label" for="dm-kapasitas">Kapasitas (orang)</label><input class="input" id="dm-kapasitas" name="kapasitas" type="number" min="1" max="20"></div>
            </div>
            <div><label class="label" for="dm-deskripsi">Deskripsi</label><textarea class="input" id="dm-deskripsi" name="deskripsi" rows="3" maxlength="1000"></textarea></div>
            <div>
                <span class="label">Fasilitas</span>
                <div id="dm-fasilitas" class="flex flex-wrap gap-2" data-nama="fasilitas_ids"></div>
                <input type="hidden" name="fasilitas_ids">
            </div>
        </div>

        {{-- Field fasilitas --}}
        <div class="mt-4 grid gap-3" data-bagian="fasilitas">
            <div><label class="label" for="dm-nama-fasilitas">Nama fasilitas</label><input class="input" id="dm-nama-fasilitas" name="nama" maxlength="50"></div>
        </div>

        <button type="submit" class="btn-gelap mt-5 w-full">Simpan</button>
    </form>
</dialog>
@endpush

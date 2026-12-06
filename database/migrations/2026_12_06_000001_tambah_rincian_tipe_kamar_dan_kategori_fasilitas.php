<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rincian tipe kamar (luas, kasur, pemandangan), kategori fasilitas,
     * dan keterangan porsi/jumlah per tipe kamar (mis. "2 orang").
     */
    public function up(): void
    {
        Schema::table('tipe_kamar', function (Blueprint $table) {
            $table->unsignedSmallInteger('luas_m2')->nullable()->after('kapasitas');
            $table->string('jenis_kasur', 50)->nullable()->after('luas_m2');
            $table->string('pemandangan', 50)->nullable()->after('jenis_kasur');
        });

        Schema::table('fasilitas', function (Blueprint $table) {
            $table->string('kategori', 20)->default('kamar')->after('nama');
        });

        Schema::table('fasilitas_tipe_kamar', function (Blueprint $table) {
            $table->string('keterangan', 50)->nullable()->after('fasilitas_id');
        });
    }

    public function down(): void
    {
        Schema::table('fasilitas_tipe_kamar', function (Blueprint $table) {
            $table->dropColumn('keterangan');
        });

        Schema::table('fasilitas', function (Blueprint $table) {
            $table->dropColumn('kategori');
        });

        Schema::table('tipe_kamar', function (Blueprint $table) {
            $table->dropColumn(['luas_m2', 'jenis_kasur', 'pemandangan']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Batas waktu tamu membayar DP. Lewat dari batas ini tanpa pembayaran,
     * reservasi dibatalkan otomatis supaya kamar kembali tersedia.
     */
    public function up(): void
    {
        Schema::table('reservasi', function (Blueprint $table) {
            $table->dateTime('batas_bayar')->nullable()->after('status_pembayaran');
            $table->index(['status', 'batas_bayar']);
        });
    }

    public function down(): void
    {
        Schema::table('reservasi', function (Blueprint $table) {
            $table->dropIndex(['status', 'batas_bayar']);
            $table->dropColumn('batas_bayar');
        });
    }
};

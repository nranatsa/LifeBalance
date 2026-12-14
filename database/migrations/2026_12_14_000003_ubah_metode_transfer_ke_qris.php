<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Klinik hanya menerima Tunai dan QRIS.
 * Pembayaran lama bermetode transfer dialihkan ke QRIS (pembayaran non-tunai) agar total laporan tetap sama.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('pembayaran')->whereIn('metode_pembayaran', ['transfer', 'midtrans'])->update(['metode_pembayaran' => 'qris']);
    }

    public function down(): void
    {
        // tidak dapat dikembalikan: metode asal tidak disimpan
    }
};

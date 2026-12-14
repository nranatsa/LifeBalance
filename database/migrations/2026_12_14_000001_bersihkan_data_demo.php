<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Membersihkan data demo yang tidak dipakai:
 * - Menghapus paket "Terapi Postur & Tulang Belakang" dan "Terapi Mobilitas Lansia"
 *   beserta reservasi & pembayarannya (agar tidak muncul lagi di laporan keuangan).
 * - Klinik tidak memakai Midtrans: pembayaran demo bermetode midtrans diubah menjadi QRIS.
 * Aman dijalankan pada database yang tidak memiliki data tersebut.
 */
return new class extends Migration
{
    public function up(): void
    {
        $paket = DB::table('paket_layanan')
            ->whereIn('nama_paket', ['Terapi Postur & Tulang Belakang', 'Terapi Mobilitas Lansia'])
            ->get(['id', 'foto_paket']);

        if ($paket->isNotEmpty()) {
            $idPaket = $paket->pluck('id');
            $idReservasi = DB::table('reservasi_antrean')->whereIn('paket_layanan_id', $idPaket)->pluck('id');

            DB::table('pembayaran')->whereIn('reservasi_id', $idReservasi)->delete();
            DB::table('reservasi_antrean')->whereIn('id', $idReservasi)->delete();
            DB::table('paket_layanan')->whereIn('id', $idPaket)->delete();

            foreach ($paket as $p) {
                if ($p->foto_paket) {
                    Storage::disk('public')->delete($p->foto_paket);
                }
            }
        }

        DB::table('pembayaran')->where('metode_pembayaran', 'midtrans')->update(['metode_pembayaran' => 'qris']);
    }

    public function down(): void
    {
        // data yang dihapus tidak dikembalikan
    }
};

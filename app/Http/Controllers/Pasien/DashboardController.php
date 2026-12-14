<?php

namespace App\Http\Controllers\Pasien;

use App\Http\Controllers\Controller;
use App\Models\PaketLayanan;
use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $pasien = $request->user()->pasien;

        $paket = PaketLayanan::published()->orderBy('harga')->get();

        $reservasiMendatang = $pasien->reservasi()
            ->with(['paket', 'terapis.user', 'pembayaran'])
            ->aktif()
            ->where('status_antrean', '!=', 'selesai')
            ->where('tanggal_praktik', '>=', today())
            ->orderBy('tanggal_praktik')
            ->orderBy('jam_mulai')
            ->limit(3)
            ->get();

        $belumDibayar = $pasien->reservasi()->with('paket')->belumDibayar()->get();

        $riwayat = $pasien->reservasi()
            ->with(['paket', 'terapis.user'])
            ->where('status_antrean', 'selesai')
            ->orderByDesc('tanggal_praktik')
            ->orderByDesc('jam_mulai')
            ->limit(4)
            ->get();

        $stat = [
            'jadwal_aktif' => $pasien->reservasi()->aktif()
                ->where('status_antrean', '!=', 'selesai')
                ->where('tanggal_praktik', '>=', today())
                ->count(),
            'sesi_selesai' => $pasien->reservasi()->where('status_antrean', 'selesai')->count(),
            'tagihan' => $belumDibayar->sum(fn ($r) => (float) $r->paket->harga),
            'jumlah_tagihan' => $belumDibayar->count(),
            'total_dibayar' => (float) Pembayaran::where('status_pembayaran', 'lunas')
                ->whereIn('reservasi_id', $pasien->reservasi()->select('id'))
                ->sum('total_bayar'),
        ];

        return view('pasien.dashboard', compact('paket', 'reservasiMendatang', 'riwayat', 'stat'));
    }
}

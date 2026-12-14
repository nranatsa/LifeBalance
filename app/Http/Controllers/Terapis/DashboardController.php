<?php

namespace App\Http\Controllers\Terapis;

use App\Http\Controllers\Controller;
use App\Models\JadwalPraktikTerapis;
use App\Models\ReservasiAntrean;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Ringkasan kerja terapis: sesi hari ini, sesi berikutnya, beban jadwal, dan statistik. */
class DashboardController extends Controller
{
    protected const STATUS_TAMPIL = ['menunggu_pembayaran', 'terjadwal', 'berlangsung', 'selesai'];

    public function index(Request $request): View
    {
        $terapis = $request->user()->terapis;
        $dasar = fn () => ReservasiAntrean::where('terapis_id', $terapis->id)
            ->whereIn('status_antrean', self::STATUS_TAMPIL);

        $stat = [
            'hari_ini' => $dasar()->whereDate('tanggal_praktik', today())->count(),
            'minggu_ini' => $dasar()->whereBetween('tanggal_praktik', [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()])->count(),
            'selesai_bulan_ini' => $dasar()->where('status_antrean', 'selesai')
                ->whereBetween('tanggal_praktik', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->count(),
            'total_pasien' => $dasar()->where('status_antrean', 'selesai')->distinct()->count('pasien_id'),
        ];

        $hariIni = $dasar()->with(['pasien.user', 'paket'])
            ->whereDate('tanggal_praktik', today())
            ->orderBy('jam_mulai')
            ->get();

        // sesi berikutnya: yang sedang berlangsung, atau terjadwal paling dekat
        $berikutnya = $hariIni->firstWhere('status_antrean', 'berlangsung')
            ?? $dasar()->with(['pasien.user', 'paket'])
                ->where('status_antrean', 'terjadwal')
                ->where(fn ($q) => $q->whereDate('tanggal_praktik', '>', today())
                    ->orWhere(fn ($q) => $q->whereDate('tanggal_praktik', today())->where('jam_mulai', '>=', now()->format('H:i'))))
                ->orderBy('tanggal_praktik')->orderBy('jam_mulai')
                ->first();

        $mendatang = $dasar()->with(['pasien.user', 'paket'])
            ->whereDate('tanggal_praktik', '>', today())
            ->orderBy('tanggal_praktik')->orderBy('jam_mulai')
            ->limit(5)
            ->get();

        // beban jadwal 7 hari ke depan (termasuk hari ini)
        $perHari = $dasar()
            ->whereBetween('tanggal_praktik', [today()->toDateString(), today()->addDays(6)->toDateString()])
            ->selectRaw('DATE(tanggal_praktik) as tgl, COUNT(*) as jumlah')
            ->groupBy('tgl')
            ->pluck('jumlah', 'tgl');
        $grafik = ['label' => [], 'nilai' => []];
        for ($i = 0; $i < 7; $i++) {
            $hari = today()->addDays($i);
            $grafik['label'][] = $i === 0 ? 'Hari ini' : $hari->translatedFormat('D, d M');
            $grafik['nilai'][] = (int) ($perHari[$hari->toDateString()] ?? 0);
        }

        // paket yang paling sering ditangani
        $paketFavorit = ReservasiAntrean::where('terapis_id', $terapis->id)
            ->where('status_antrean', 'selesai')
            ->join('paket_layanan as p', 'p.id', '=', 'reservasi_antrean.paket_layanan_id')
            ->select('p.nama_paket', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('p.id', 'p.nama_paket')
            ->orderByDesc('jumlah')
            ->limit(5)
            ->get();

        $jamPraktik = $terapis->jadwalPraktik()->orderBy('jam_mulai')->get()
            ->sortBy(fn ($j) => array_search($j->hari, JadwalPraktikTerapis::HARI))
            ->groupBy('hari');

        return view('terapis.dashboard', compact('terapis', 'stat', 'hariIni', 'berikutnya', 'mendatang', 'grafik', 'paketFavorit', 'jamPraktik'));
    }
}

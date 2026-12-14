<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaketLayanan;
use App\Models\Pembayaran;
use App\Models\ReservasiAntrean;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan keuangan: pendapatan berasal dari pembayaran berstatus "lunas"
 * pada rentang tanggal_bayar yang dipilih. Pembayaran yang dibatalkan tidak dihitung.
 */
class LaporanKeuanganController extends Controller
{
    public function index(Request $request): View
    {
        [$dari, $sampai] = $this->rentang($request);

        $dasar = fn () => Pembayaran::query()
            ->where('status_pembayaran', 'lunas')
            ->whereBetween('tanggal_bayar', [$dari, $sampai]);

        $total = (float) $dasar()->sum('total_bayar');
        $jumlah = $dasar()->count();

        $ringkasan = [
            'total' => $total,
            'jumlah' => $jumlah,
            'rata_rata' => $jumlah ? $total / $jumlah : 0,
        ];

        // selalu tampilkan semua metode yang diterima klinik (Tunai & QRIS), walau 0 transaksi
        $hitungMetode = $dasar()
            ->selectRaw('metode_pembayaran, COUNT(*) as jumlah, SUM(total_bayar) as total')
            ->groupBy('metode_pembayaran')
            ->get()
            ->keyBy('metode_pembayaran');
        $perMetode = collect(Pembayaran::METODE)->map(fn ($label, $kode) => (object) [
            'metode_pembayaran' => $kode,
            'jumlah' => (int) ($hitungMetode[$kode]->jumlah ?? 0),
            'total' => (float) ($hitungMetode[$kode]->total ?? 0),
        ])->values();

        // mengikuti tabel paket layanan: semua paket tampil, termasuk yang belum ada transaksi
        $hitungPaket = $dasar()
            ->join('reservasi_antrean as r', 'r.id', '=', 'pembayaran.reservasi_id')
            ->selectRaw('r.paket_layanan_id, COUNT(*) as jumlah, SUM(pembayaran.total_bayar) as total')
            ->groupBy('r.paket_layanan_id')
            ->get()
            ->keyBy('paket_layanan_id');
        $perPaket = PaketLayanan::orderBy('nama_paket')->get(['id', 'nama_paket', 'status_publish'])
            ->map(fn ($p) => (object) [
                'nama_paket' => $p->nama_paket,
                'status_publish' => $p->status_publish,
                'jumlah' => (int) ($hitungPaket[$p->id]->jumlah ?? 0),
                'total' => (float) ($hitungPaket[$p->id]->total ?? 0),
            ])
            ->sortByDesc('total')
            ->values();

        // grafik harian; hari tanpa transaksi diisi 0 supaya sumbu waktu utuh
        $harian = $dasar()
            ->selectRaw('DATE(tanggal_bayar) as tgl, SUM(total_bayar) as total')
            ->groupBy('tgl')
            ->pluck('total', 'tgl');

        $grafik = ['label' => [], 'nilai' => []];
        foreach (CarbonPeriod::create($dari->copy()->startOfDay(), $sampai->copy()->startOfDay()) as $hari) {
            $grafik['label'][] = $hari->translatedFormat('d M');
            $grafik['nilai'][] = (float) ($harian[$hari->toDateString()] ?? 0);
        }

        // tagihan berjalan: sesi selesai yang belum dibayar (semua periode)
        $belumDibayar = ReservasiAntrean::with(['pasien.user', 'paket'])
            ->belumDibayar()
            ->orderBy('tanggal_praktik')
            ->get();
        $totalTagihan = $belumDibayar->sum(fn ($r) => (float) $r->paket->harga);

        $transaksi = $dasar()
            ->with(['reservasi.pasien.user', 'reservasi.paket', 'verifikator'])
            ->orderByDesc('tanggal_bayar')
            ->paginate(15)
            ->withQueryString();

        return view('admin.laporan.index', [
            'dari' => $dari,
            'sampai' => $sampai,
            'ringkasan' => $ringkasan,
            'perMetode' => $perMetode,
            'perPaket' => $perPaket,
            'grafik' => $grafik,
            'belumDibayar' => $belumDibayar,
            'totalTagihan' => $totalTagihan,
            'transaksi' => $transaksi,
        ]);
    }

    /** Unduh transaksi pada rentang yang sama sebagai CSV (dibuka langsung di Excel). */
    public function export(Request $request): StreamedResponse
    {
        [$dari, $sampai] = $this->rentang($request);

        $nama = 'laporan-keuangan-'.$dari->toDateString().'_sd_'.$sampai->toDateString().'.csv';

        return response()->streamDownload(function () use ($dari, $sampai) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Tanggal Bayar', 'Kode Booking', 'Pasien', 'Paket', 'Metode', 'Total (Rp)', 'Dicatat Oleh'], ';');

            Pembayaran::with(['reservasi.pasien.user', 'reservasi.paket', 'verifikator'])
                ->where('status_pembayaran', 'lunas')
                ->whereBetween('tanggal_bayar', [$dari, $sampai])
                ->orderBy('tanggal_bayar')
                ->chunk(200, function ($baris) use ($out) {
                    foreach ($baris as $p) {
                        fputcsv($out, [
                            $p->tanggal_bayar?->format('Y-m-d H:i'),
                            $p->reservasi->kode_booking,
                            $p->reservasi->pasien->user->nama_lengkap,
                            $p->reservasi->paket->nama_paket,
                            Pembayaran::METODE[$p->metode_pembayaran] ?? ucfirst($p->metode_pembayaran),
                            (int) $p->total_bayar,
                            $p->verifikator->nama_lengkap ?? '',
                        ], ';');
                    }
                });

            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Rentang tanggal dari query string (?dari=&sampai=). Default: awal bulan ini sampai hari ini.
     * Rentang yang tidak valid atau lebih dari 1 tahun diganti ke default.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function rentang(Request $request): array
    {
        $awal = now()->startOfMonth();
        $akhir = now();

        $valid = Validator::make($request->only('dari', 'sampai'), [
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ])->passes();

        if ($valid) {
            $awal = $request->filled('dari') ? Carbon::createFromFormat('Y-m-d', $request->input('dari')) : $awal;
            $akhir = $request->filled('sampai') ? Carbon::createFromFormat('Y-m-d', $request->input('sampai')) : $akhir;
        }

        $awal = $awal->copy()->startOfDay();
        $akhir = $akhir->copy()->endOfDay();

        if ($awal->gt($akhir) || $awal->diffInDays($akhir) > 366) {
            $awal = now()->startOfMonth();
            $akhir = now()->endOfDay();
        }

        return [$awal, $akhir];
    }
}

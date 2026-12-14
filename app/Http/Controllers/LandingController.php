<?php

namespace App\Http\Controllers;

use App\Models\PaketLayanan;
use App\Models\Pasien;
use App\Models\ReservasiAntrean;
use App\Models\Terapis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Halaman publik sebelum login: paket layanan & daftar terapis. */
class LandingController extends Controller
{
    public function __invoke(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect(auth()->user()->dashboardRoute());
        }

        $paket = PaketLayanan::published()->orderBy('harga')->get();

        $terapis = Terapis::with('user')->aktif()->get();

        $stat = [
            'terapis' => $terapis->count(),
            'paket' => $paket->count(),
            'pasien' => Pasien::count(),
            'sesi_selesai' => ReservasiAntrean::where('status_antrean', 'selesai')->count(),
        ];

        // slideshow hero: foto paket yang dipublish, dilengkapi ilustrasi bawaan bila kurang dari 3
        $slides = $paket->filter(fn ($p) => $p->foto_paket && Storage::disk('public')->exists($p->foto_paket))
            ->take(6)
            ->map(fn ($p) => ['src' => asset('storage/'.$p->foto_paket), 'label' => $p->nama_paket])
            ->values();

        $cadangan = [
            ['konsultasi-asesmen', 'Konsultasi & asesmen'],
            ['terapi-reguler', 'Terapi gerak terarah'],
            ['pijat-relaksasi', 'Relaksasi otot'],
            ['fisioterapi-anak', 'Terapi tumbuh kembang'],
        ];
        foreach ($cadangan as [$file, $label]) {
            if ($slides->count() >= 3) {
                break;
            }
            $slides->push(['src' => asset("hopewell/assets/images/hero/{$file}.jpg"), 'label' => $label]);
        }

        return view('landing', compact('paket', 'terapis', 'stat', 'slides'));
    }
}

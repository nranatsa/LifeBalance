<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\ReservasiAntrean;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Seluruh pembayaran dikelola admin. Pasien membayar langsung ke klinik SETELAH sesi selesai,
 * lalu admin mencatatnya di sini. Pencatatan pembayaran tidak mengubah status antrean.
 */
class PembayaranController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'in:lunas,ditolak'],
            'metode' => ['nullable', 'in:'.implode(',', array_keys(Pembayaran::METODE))],
            'tanggal' => ['nullable', 'date'],
        ]);

        $pembayaran = Pembayaran::with(['reservasi.pasien.user', 'reservasi.paket'])
            // cari berdasarkan kode booking reservasi (sebagian kode juga cocok)
            ->when($filter['q'] ?? null, fn ($q, $kode) => $q->whereHas('reservasi',
                fn ($r) => $r->where('kode_booking', 'like', '%'.trim($kode).'%')))
            ->when($filter['status'] ?? null, fn ($q, $status) => $q->where('status_pembayaran', $status))
            ->when($filter['metode'] ?? null, fn ($q, $metode) => $q->where('metode_pembayaran', $metode))
            ->when($filter['tanggal'] ?? null, fn ($q, $tanggal) => $q->whereDate('tanggal_bayar', $tanggal))
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $menungguBayar = ReservasiAntrean::belumDibayar()->count();
        $adaFilter = collect($filter)->filter(fn ($v) => filled($v))->isNotEmpty();

        return view('admin.pembayaran.index', compact('pembayaran', 'menungguBayar', 'adaFilter'));
    }

    public function create(Request $request): View
    {
        $menunggu = ReservasiAntrean::with(['pasien.user', 'paket'])
            ->belumDibayar()
            ->orderBy('tanggal_praktik')
            ->orderBy('jam_mulai')
            ->get();

        $terpilih = $menunggu->firstWhere('id', $request->integer('reservasi'));

        return view('admin.pembayaran.create', compact('menunggu', 'terpilih'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reservasi_id' => ['required', 'integer', 'exists:reservasi_antrean,id'],
            'metode_pembayaran' => ['required', 'in:'.implode(',', array_keys(Pembayaran::METODE))],
            'total_bayar' => ['required', 'numeric', 'min:0'],
            'bukti_pembayaran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $pembayaran = DB::transaction(function () use ($request, $data) {
            $reservasi = ReservasiAntrean::whereKey($data['reservasi_id'])->lockForUpdate()->first();

            // pembayaran hanya untuk sesi yang sudah selesai dan belum lunas
            if ($reservasi->status_antrean !== 'selesai' || $reservasi->pembayaranLunas()->exists()) {
                return null;
            }

            return Pembayaran::create([
                'reservasi_id' => $reservasi->id,
                'total_bayar' => $data['total_bayar'],
                'metode_pembayaran' => $data['metode_pembayaran'],
                'bukti_pembayaran' => $request->hasFile('bukti_pembayaran')
                    ? $request->file('bukti_pembayaran')->store('bukti-pembayaran', 'public')
                    : null,
                'status_pembayaran' => 'lunas',
                'diverifikasi_oleh' => $request->user()->id,
                'tanggal_bayar' => now(),
            ]);
        });

        if (! $pembayaran) {
            return back()->withInput()->with('error', 'Pembayaran hanya bisa dicatat untuk sesi yang sudah selesai dan belum dibayar.');
        }

        return redirect()->route('admin.pembayaran.show', $pembayaran)
            ->with('success', 'Pembayaran dicatat sebagai lunas.');
    }

    public function show(Pembayaran $pembayaran): View
    {
        $pembayaran->load(['reservasi.pasien.user', 'reservasi.paket', 'reservasi.terapis.user', 'verifikator']);

        return view('admin.pembayaran.show', compact('pembayaran'));
    }

    public function edit(Pembayaran $pembayaran): View
    {
        $pembayaran->load(['reservasi.pasien.user', 'reservasi.paket', 'reservasi.terapis.user', 'verifikator']);

        return view('admin.pembayaran.edit', compact('pembayaran'));
    }

    /** Memperbaiki data pembayaran yang sudah dicatat (metode, nominal, tanggal, status, bukti). */
    public function update(Request $request, Pembayaran $pembayaran): RedirectResponse
    {
        $data = $request->validate([
            'metode_pembayaran' => ['required', 'in:'.implode(',', array_keys(Pembayaran::METODE))],
            'total_bayar' => ['required', 'numeric', 'min:0'],
            'tanggal_bayar' => ['required', 'date', 'before_or_equal:now'],
            'status_pembayaran' => ['required', 'in:lunas,ditolak'],
            'bukti_pembayaran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'hapus_bukti' => ['nullable', 'boolean'],
        ], [
            'tanggal_bayar.before_or_equal' => 'Tanggal bayar tidak boleh di masa depan.',
        ]);

        // satu reservasi hanya boleh punya satu pembayaran lunas
        if ($data['status_pembayaran'] === 'lunas' && Pembayaran::where('reservasi_id', $pembayaran->reservasi_id)
            ->where('status_pembayaran', 'lunas')->whereKeyNot($pembayaran->id)->exists()) {
            return back()->withInput()->with('error', 'Reservasi ini sudah punya pembayaran lunas lain. Batalkan pembayaran tersebut terlebih dahulu.');
        }

        $bukti = $pembayaran->bukti_pembayaran;
        if ($request->hasFile('bukti_pembayaran') || $request->boolean('hapus_bukti')) {
            if ($bukti) {
                Storage::disk('public')->delete($bukti);
            }
            $bukti = $request->hasFile('bukti_pembayaran')
                ? $request->file('bukti_pembayaran')->store('bukti-pembayaran', 'public')
                : null;
        }

        $pembayaran->update([
            'metode_pembayaran' => $data['metode_pembayaran'],
            'total_bayar' => $data['total_bayar'],
            'tanggal_bayar' => $data['tanggal_bayar'],
            'status_pembayaran' => $data['status_pembayaran'],
            'bukti_pembayaran' => $bukti,
            'diverifikasi_oleh' => $request->user()->id,
        ]);

        return redirect()->route('admin.pembayaran.show', $pembayaran)->with('success', 'Data pembayaran berhasil diperbarui.');
    }

    /** Membatalkan pembayaran yang salah catat. Reservasi kembali tercatat belum dibayar. */
    public function batalkan(Request $request, Pembayaran $pembayaran): RedirectResponse
    {
        if ($pembayaran->status_pembayaran !== 'lunas') {
            return back()->with('error', 'Pembayaran ini sudah dibatalkan.');
        }

        $pembayaran->update([
            'status_pembayaran' => 'ditolak',
            'diverifikasi_oleh' => $request->user()->id,
        ]);

        return back()->with('success', 'Pembayaran dibatalkan. Sesi ini kembali tercatat belum dibayar.');
    }
}

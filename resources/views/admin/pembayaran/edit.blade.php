@extends('layouts.spark')

@section('title', 'Edit Pembayaran')
@section('page_title', 'Edit Pembayaran')
@section('page_subtitle', ($pembayaran->reservasi?->kode_booking ?? '').' · '.($pembayaran->reservasi?->pasien?->user?->nama_lengkap ?? ''))
@section('page_actions')
    <a href="{{ route('admin.pembayaran.show', $pembayaran) }}" class="btn-custom btn-custom-light"><i class="bi bi-arrow-left"></i> Kembali</a>
@endsection

@section('content')
@php
    $r = $pembayaran->reservasi;
    $metode = ['tunai' => ['Tunai', 'bi-cash-stack'], 'qris' => ['QRIS', 'bi-qr-code']];
@endphp
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-light shadow-sm p-4">
            @if ($errors->any())
                <div class="alert alert-danger" style="border-radius:12px;">
                    <ul class="mb-0 ps-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <form action="{{ route('admin.pembayaran.update', $pembayaran) }}" method="POST" enctype="multipart/form-data">
                @csrf @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label-custom" for="metode_pembayaran">Metode Pembayaran</label>
                        <select name="metode_pembayaran" id="metode_pembayaran" class="form-select-custom" required>
                            @foreach ($metode as $v => [$l, $i])
                                <option value="{{ $v }}" @selected(old('metode_pembayaran', $pembayaran->metode_pembayaran) === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label-custom" for="total_bayar">Total Dibayar (Rp)</label>
                        <input type="number" name="total_bayar" id="total_bayar" min="0" step="1000" class="form-control-custom" required
                               value="{{ old('total_bayar', (int) $pembayaran->total_bayar) }}">
                        @if ($r?->paket)
                            <div class="small text-muted mt-1">Harga paket: Rp {{ number_format($r->paket->harga, 0, ',', '.') }}</div>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label-custom" for="tanggal_bayar">Tanggal &amp; Jam Bayar</label>
                        <input type="datetime-local" name="tanggal_bayar" id="tanggal_bayar" class="form-control-custom" required
                               max="{{ now()->format('Y-m-d\TH:i') }}"
                               value="{{ old('tanggal_bayar', $pembayaran->tanggal_bayar?->format('Y-m-d\TH:i')) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label-custom" for="status_pembayaran">Status</label>
                        <select name="status_pembayaran" id="status_pembayaran" class="form-select-custom" required>
                            <option value="lunas" @selected(old('status_pembayaran', $pembayaran->status_pembayaran) === 'lunas')>Lunas</option>
                            <option value="ditolak" @selected(old('status_pembayaran', $pembayaran->status_pembayaran) === 'ditolak')>Dibatalkan (salah catat)</option>
                        </select>
                        <div class="small text-muted mt-1">Pembayaran yang dibatalkan tidak dihitung di laporan keuangan.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label-custom" for="bukti_pembayaran">Bukti Pembayaran</label>
                        <input type="file" name="bukti_pembayaran" id="bukti_pembayaran" class="form-control-custom" accept=".jpg,.jpeg,.png,.pdf">
                        <div class="small text-muted mt-1">
                            @if ($pembayaran->bukti_pembayaran)
                                Sudah ada bukti terlampir
                                (<a href="{{ asset('storage/'.$pembayaran->bukti_pembayaran) }}" target="_blank">lihat</a>).
                                Unggah file baru untuk menggantinya.
                            @else
                                Opsional. JPG, PNG, atau PDF, maksimal 4 MB.
                            @endif
                        </div>
                        @if ($pembayaran->bukti_pembayaran)
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="hapus_bukti" value="1" id="hapus_bukti" @checked(old('hapus_bukti'))>
                                <label class="form-check-label small" for="hapus_bukti">Hapus bukti yang sekarang</label>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn-custom btn-custom-primary"><i class="bi bi-check-lg"></i> Simpan Perubahan</button>
                    <a href="{{ route('admin.pembayaran.show', $pembayaran) }}" class="btn-custom btn-custom-light">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-light shadow-sm p-4">
            <h5 class="card-title mb-3">Sesi yang Dibayar</h5>
            <dl class="row mb-0 small">
                <dt class="col-5">Kode</dt><dd class="col-7">{{ $r?->kode_booking ?? '-' }}</dd>
                <dt class="col-5">Pasien</dt><dd class="col-7">{{ $r?->pasien?->user?->nama_lengkap ?? '-' }}</dd>
                <dt class="col-5">Paket</dt><dd class="col-7">{{ $r?->paket?->nama_paket ?? '-' }}</dd>
                <dt class="col-5">Terapis</dt><dd class="col-7">{{ $r?->terapis?->user?->nama_lengkap ?? '-' }}</dd>
                <dt class="col-5">Jadwal</dt><dd class="col-7">{{ $r?->exists ? $r->tanggal_praktik->translatedFormat('d M Y').', '.$r->jam : '-' }}</dd>
                <dt class="col-5">Terakhir dicatat</dt><dd class="col-7">{{ $pembayaran->verifikator?->nama_lengkap ?? '-' }}</dd>
            </dl>
        </div>
    </div>
</div>
@endsection

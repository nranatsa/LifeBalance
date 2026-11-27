@extends('layouts.spark')

@section('title', 'Laporan Keuangan')
@section('page_title', 'Laporan Keuangan')
@section('page_subtitle', 'Periode '.$dari->translatedFormat('d M Y').' - '.$sampai->translatedFormat('d M Y').'. Hanya pembayaran lunas yang dihitung sebagai pendapatan.')
@section('page_actions')
    <div class="d-flex gap-2 no-print">
        <a href="{{ route('admin.laporan.export', ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()]) }}" class="btn-custom btn-custom-outline-primary">
            <i class="bi bi-file-earmark-spreadsheet"></i> Unduh CSV
        </a>
        <button type="button" class="btn-custom btn-custom-primary" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
    </div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('spark/assets/libs/apexcharts/apexcharts.css') }}">
<style>
    @media print {
        .sidebar-wrapper, .navbar-custom, .no-print, .pagination { display: none !important; }
        .main-wrapper { margin: 0 !important; padding: 0 !important; width: 100% !important; }
        .card { box-shadow: none !important; break-inside: avoid; }
    }
</style>
@endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $metodeLabel = ['tunai' => 'Tunai', 'transfer' => 'Transfer Bank', 'qris' => 'QRIS', 'midtrans' => 'Midtrans'];
@endphp

{{-- Filter periode --}}
<div class="card border-light shadow-sm p-4 mb-4 no-print">
    <form method="GET" action="{{ route('admin.laporan.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label-custom">Dari</label>
            <input type="text" name="dari" data-datepicker value="{{ $dari->toDateString() }}" class="form-control-custom" required>
        </div>
        <div class="col-md-3">
            <label class="form-label-custom">Sampai</label>
            <input type="text" name="sampai" data-datepicker value="{{ $sampai->toDateString() }}" class="form-control-custom" required>
        </div>
        <div class="col-auto">
            <button class="btn-custom btn-custom-primary" type="submit"><i class="bi bi-funnel"></i> Terapkan</button>
        </div>
        <div class="col d-flex flex-wrap gap-2 justify-content-md-end">
            <a class="btn-custom btn-custom-light" href="{{ route('admin.laporan.index', ['dari' => now()->startOfMonth()->toDateString(), 'sampai' => now()->toDateString()]) }}">Bulan ini</a>
            <a class="btn-custom btn-custom-light" href="{{ route('admin.laporan.index', ['dari' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(), 'sampai' => now()->subMonthNoOverflow()->endOfMonth()->toDateString()]) }}">Bulan lalu</a>
            <a class="btn-custom btn-custom-light" href="{{ route('admin.laporan.index', ['dari' => now()->startOfYear()->toDateString(), 'sampai' => now()->toDateString()]) }}">Tahun ini</a>
        </div>
    </form>
</div>

{{-- Ringkasan --}}
<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="card card-stat">
            <div class="card-header"><span class="stat-label">Total Pendapatan</span><i class="bi bi-cash-coin fs-4"></i></div>
            <div class="stat-value">{{ $rp($ringkasan['total']) }}</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card card-stat">
            <div class="card-header"><span class="stat-label">Jumlah Transaksi</span><i class="bi bi-receipt fs-4"></i></div>
            <div class="stat-value">{{ number_format($ringkasan['jumlah'], 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card card-stat">
            <div class="card-header"><span class="stat-label">Rata-rata per Transaksi</span><i class="bi bi-calculator fs-4"></i></div>
            <div class="stat-value">{{ $rp($ringkasan['rata_rata']) }}</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card card-stat">
            <div class="card-header"><span class="stat-label">Belum Dibayar (saat ini)</span><i class="bi bi-hourglass-split fs-4"></i></div>
            <div class="stat-value">{{ $rp($totalTagihan) }}</div>
            <div class="small text-muted mt-1">{{ $belumDibayar->count() }} sesi selesai</div>
        </div>
    </div>
</div>

{{-- Grafik --}}
<div class="card border-light shadow-sm p-4 mb-4">
    <h5 class="card-title mb-3">Pendapatan Harian</h5>
    @if ($ringkasan['jumlah'] === 0)
        <p class="text-muted mb-0">Belum ada pembayaran lunas pada periode ini.</p>
    @else
        <div id="grafik-pendapatan"></div>
    @endif
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card border-light shadow-sm p-4 h-100">
            <h5 class="card-title mb-3">Per Metode Pembayaran</h5>
            <div class="table-responsive">
                <table class="table-custom">
                    <thead><tr><th>Metode</th><th class="text-end">Transaksi</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    @forelse ($perMetode as $m)
                        <tr>
                            <td>{{ $metodeLabel[$m->metode_pembayaran] ?? ucfirst($m->metode_pembayaran) }}</td>
                            <td class="text-end">{{ $m->jumlah }}</td>
                            <td class="text-end table-amount">{{ $rp($m->total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">Tidak ada data.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card border-light shadow-sm p-4 h-100">
            <h5 class="card-title mb-3">Per Paket Layanan</h5>
            <div class="table-responsive">
                <table class="table-custom">
                    <thead><tr><th>Paket</th><th class="text-end">Transaksi</th><th class="text-end">Total</th><th class="text-end">Porsi</th></tr></thead>
                    <tbody>
                    @forelse ($perPaket as $p)
                        <tr>
                            <td>{{ $p->nama_paket }}</td>
                            <td class="text-end">{{ $p->jumlah }}</td>
                            <td class="text-end table-amount">{{ $rp($p->total) }}</td>
                            <td class="text-end">{{ $ringkasan['total'] > 0 ? number_format($p->total / $ringkasan['total'] * 100, 1, ',', '.') : 0 }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada data.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Belum dibayar --}}
@if ($belumDibayar->isNotEmpty())
<div class="card border-light shadow-sm p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="card-title mb-0">Sesi Selesai, Belum Dibayar</h5>
        <a href="{{ route('admin.pembayaran.create') }}" class="small no-print">Catat pembayaran</a>
    </div>
    <div class="table-responsive">
        <table class="table-custom">
            <thead><tr><th>Tanggal Sesi</th><th>Kode</th><th>Pasien</th><th>Paket</th><th class="text-end">Tagihan</th><th class="no-print"></th></tr></thead>
            <tbody>
            @foreach ($belumDibayar as $r)
                <tr>
                    <td>{{ $r->tanggal_praktik->translatedFormat('d M Y') }}</td>
                    <td class="table-order-id">{{ $r->kode_booking }}</td>
                    <td>{{ $r->pasien->user->nama_lengkap }}</td>
                    <td>{{ $r->paket->nama_paket }}</td>
                    <td class="text-end table-amount">{{ $rp($r->paket->harga) }}</td>
                    <td class="text-center no-print"><a href="{{ route('admin.pembayaran.create', ['reservasi' => $r->id]) }}" class="table-btn-action" title="Catat pembayaran"><i class="bi bi-wallet2"></i></a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- Rincian transaksi --}}
<div class="card border-light shadow-sm p-4">
    <h5 class="card-title mb-3">Rincian Transaksi</h5>
    <div class="table-responsive">
        <table class="table-custom">
            <thead><tr><th>Tanggal Bayar</th><th>Kode</th><th>Pasien</th><th>Paket</th><th>Metode</th><th class="text-end">Total</th><th>Dicatat Oleh</th></tr></thead>
            <tbody>
            @forelse ($transaksi as $t)
                <tr>
                    <td>{{ $t->tanggal_bayar?->translatedFormat('d M Y H:i') }}</td>
                    <td class="table-order-id"><a href="{{ route('admin.pembayaran.show', $t) }}">{{ $t->reservasi->kode_booking }}</a></td>
                    <td>{{ $t->reservasi->pasien->user->nama_lengkap }}</td>
                    <td>{{ $t->reservasi->paket->nama_paket }}</td>
                    <td>{{ $metodeLabel[$t->metode_pembayaran] ?? ucfirst($t->metode_pembayaran) }}</td>
                    <td class="text-end table-amount">{{ $rp($t->total_bayar) }}</td>
                    <td>{{ $t->verifikator?->nama_lengkap ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada transaksi pada periode ini.</td></tr>
            @endforelse
            </tbody>
            @if ($transaksi->total() > 0)
            <tfoot>
                <tr><th colspan="5" class="text-end">Total periode</th><th class="text-end">{{ $rp($ringkasan['total']) }}</th><th></th></tr>
            </tfoot>
            @endif
        </table>
    </div>
    <div class="mt-3 no-print">{{ $transaksi->links() }}</div>
</div>
@endsection

@if ($ringkasan['jumlah'] > 0)
@push('scripts')
<script src="{{ asset('spark/assets/libs/apexcharts/apexcharts.min.js') }}"></script>
<script>
    new ApexCharts(document.getElementById('grafik-pendapatan'), {
        chart: { type: 'bar', height: 320, toolbar: { show: false }, fontFamily: 'inherit' },
        series: [{ name: 'Pendapatan', data: @json($grafik['nilai']) }],
        xaxis: { categories: @json($grafik['label']), tickAmount: 12, labels: { rotate: -45 } },
        yaxis: { labels: { formatter: function (v) { return 'Rp ' + Math.round(v).toLocaleString('id-ID'); } } },
        dataLabels: { enabled: false },
        plotOptions: { bar: { borderRadius: 4, columnWidth: '60%' } },
        tooltip: { y: { formatter: function (v) { return 'Rp ' + Math.round(v).toLocaleString('id-ID'); } } }
    }).render();
</script>
@endpush
@endif

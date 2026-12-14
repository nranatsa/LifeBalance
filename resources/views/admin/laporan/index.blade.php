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
<link rel="stylesheet" href="{{ asset('spark/assets/css/admin-colorful.css') }}">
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
    $metodeIkon = ['tunai' => 'bi-cash-stack', 'transfer' => 'bi-bank', 'qris' => 'bi-qr-code', 'midtrans' => 'bi-credit-card'];
    $metodeWarna = ['tunai' => 'c-emerald', 'transfer' => 'c-sky', 'qris' => 'c-violet', 'midtrans' => 'c-amber'];
    $metodeHex = ['tunai' => '#10B981', 'transfer' => '#0EA5E9', 'qris' => '#8B5CF6', 'midtrans' => '#F59E0B'];
    $paletWarna = ['c-emerald', 'c-sky', 'c-violet', 'c-amber', 'c-rose', 'c-teal', 'c-indigo'];

    // preset periode + penanda chip aktif
    $preset = [
        'Bulan ini' => [now()->startOfMonth()->toDateString(), now()->toDateString(), 'bi-calendar-event'],
        'Bulan lalu' => [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString(), 'bi-calendar-minus'],
        'Tahun ini' => [now()->startOfYear()->toDateString(), now()->toDateString(), 'bi-calendar3'],
    ];
    $periodeAktif = [$dari->toDateString(), $sampai->toDateString()];
    $jumlahHari = $dari->copy()->startOfDay()->diffInDays($sampai->copy()->startOfDay()) + 1;
    $hariTerbaik = $ringkasan['jumlah'] > 0 ? array_keys($grafik['nilai'], max($grafik['nilai']))[0] : null;
@endphp

{{-- Filter periode --}}
<div class="lb-filter no-print">
    <form method="GET" action="{{ route('admin.laporan.index') }}" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label-custom"><i class="bi bi-calendar2-range text-success me-1"></i> Dari</label>
            <input type="text" name="dari" data-datepicker value="{{ $dari->toDateString() }}" class="form-control-custom" required>
        </div>
        <div class="col-md-3">
            <label class="form-label-custom"><i class="bi bi-calendar2-check text-success me-1"></i> Sampai</label>
            <input type="text" name="sampai" data-datepicker value="{{ $sampai->toDateString() }}" class="form-control-custom" required>
        </div>
        <div class="col-auto">
            <button class="btn-custom btn-custom-primary" type="submit"><i class="bi bi-funnel"></i> Terapkan</button>
        </div>
        <div class="col d-flex flex-wrap gap-2 justify-content-md-end">
            @foreach ($preset as $label => [$pDari, $pSampai, $pIkon])
                <a class="lb-chip {{ $periodeAktif === [$pDari, $pSampai] ? 'active' : '' }}"
                   href="{{ route('admin.laporan.index', ['dari' => $pDari, 'sampai' => $pSampai]) }}">
                    <i class="bi {{ $pIkon }}"></i> {{ $label }}
                </a>
            @endforeach
        </div>
    </form>
</div>

{{-- Ringkasan --}}
<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="lb-grad g-emerald">
            <span class="lb-grad-icon"><i class="bi bi-cash-coin"></i></span>
            <div class="lb-grad-label">Total Pendapatan</div>
            <div class="lb-grad-value">{{ $rp($ringkasan['total']) }}</div>
            <div class="lb-grad-foot">{{ $jumlahHari }} hari periode laporan</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="lb-grad g-sky">
            <span class="lb-grad-icon"><i class="bi bi-receipt"></i></span>
            <div class="lb-grad-label">Jumlah Transaksi</div>
            <div class="lb-grad-value">{{ number_format($ringkasan['jumlah'], 0, ',', '.') }}</div>
            <div class="lb-grad-foot">Pembayaran berstatus lunas</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="lb-grad g-violet">
            <span class="lb-grad-icon"><i class="bi bi-calculator"></i></span>
            <div class="lb-grad-label">Rata-rata per Transaksi</div>
            <div class="lb-grad-value">{{ $rp($ringkasan['rata_rata']) }}</div>
            <div class="lb-grad-foot">≈ {{ $rp($ringkasan['total'] / max($jumlahHari, 1)) }} per hari</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="lb-grad g-amber">
            <span class="lb-grad-icon"><i class="bi bi-hourglass-split"></i></span>
            <div class="lb-grad-label">Belum Dibayar (saat ini)</div>
            <div class="lb-grad-value">{{ $rp($totalTagihan) }}</div>
            <div class="lb-grad-foot">{{ $belumDibayar->count() }} sesi selesai</div>
        </div>
    </div>
</div>

{{-- Grafik pendapatan harian --}}
<div class="lb-panel c-emerald mb-4" style="height:auto">
    <div class="lb-panel-head">
        <h5 class="lb-panel-title">
            <span class="lb-dot-icon"><i class="bi bi-graph-up-arrow"></i></span>
            <span>Pendapatan Harian<br><span class="lb-panel-sub">{{ $dari->translatedFormat('d M') }} – {{ $sampai->translatedFormat('d M Y') }}</span></span>
        </h5>
        @if ($hariTerbaik !== null)
            <span class="lb-badge c-emerald"><i class="bi bi-trophy"></i> Tertinggi: {{ $grafik['label'][$hariTerbaik] }} · {{ $rp($grafik['nilai'][$hariTerbaik]) }}</span>
        @endif
    </div>
    @if ($ringkasan['jumlah'] === 0)
        <div class="lb-empty c-emerald">
            <div class="lb-empty-icon"><i class="bi bi-bar-chart-line"></i></div>
            <div class="lb-empty-title">Belum ada pembayaran lunas</div>
            <p>Grafik akan tampil setelah ada pembayaran lunas pada periode ini.</p>
        </div>
    @else
        <div id="grafik-pendapatan"></div>
    @endif
</div>

{{-- Rincian per metode & per paket --}}
<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="lb-panel c-sky">
            <div class="lb-panel-head">
                <h5 class="lb-panel-title">
                    <span class="lb-dot-icon"><i class="bi bi-wallet2"></i></span>
                    Per Metode Pembayaran
                </h5>
            </div>
            @if ($perMetode->isEmpty())
                <div class="lb-empty c-sky">
                    <div class="lb-empty-icon"><i class="bi bi-credit-card-2-front"></i></div>
                    <div class="lb-empty-title">Tidak ada data</div>
                    <p>Belum ada transaksi pada periode ini.</p>
                </div>
            @else
                <div id="grafik-metode" class="mb-2"></div>
                @foreach ($perMetode as $m)
                    @php $kode = $m->metode_pembayaran; @endphp
                    <div class="lb-legend-row {{ $metodeWarna[$kode] ?? 'c-indigo' }}">
                        <span class="lb-legend-dot"></span>
                        <span class="flex-grow-1 fw-semibold">
                            <i class="bi {{ $metodeIkon[$kode] ?? 'bi-wallet' }} me-1" style="color: var(--c)"></i>
                            {{ $metodeLabel[$kode] ?? ucfirst($kode) }}
                        </span>
                        <span class="text-muted small">{{ $m->jumlah }} trx</span>
                        <span class="fw-bold text-end" style="min-width: 110px">{{ $rp($m->total) }}</span>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
    <div class="col-lg-7">
        <div class="lb-panel c-violet">
            <div class="lb-panel-head">
                <h5 class="lb-panel-title">
                    <span class="lb-dot-icon"><i class="bi bi-box-seam"></i></span>
                    Per Paket Layanan
                </h5>
                @if ($perPaket->isNotEmpty())
                    <span class="lb-panel-sub">{{ $perPaket->count() }} paket terjual</span>
                @endif
            </div>
            @forelse ($perPaket as $p)
                @php $porsi = $ringkasan['total'] > 0 ? $p->total / $ringkasan['total'] * 100 : 0; @endphp
                <div class="lb-bar-row {{ $paletWarna[$loop->index % count($paletWarna)] }}">
                    <div class="lb-bar-top">
                        <span class="lb-bar-name"><span class="lb-legend-dot d-inline-block me-2 align-middle"></span>{{ $p->nama_paket }}</span>
                        <span class="lb-bar-meta">{{ $p->jumlah }} trx · <strong class="text-dark">{{ $rp($p->total) }}</strong> · {{ number_format($porsi, 1, ',', '.') }}%</span>
                    </div>
                    <div class="lb-bar"><span style="width: {{ $porsi }}%"></span></div>
                </div>
            @empty
                <div class="lb-empty c-violet">
                    <div class="lb-empty-icon"><i class="bi bi-box2"></i></div>
                    <div class="lb-empty-title">Tidak ada data</div>
                    <p>Belum ada paket yang terbayar pada periode ini.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>

{{-- Belum dibayar --}}
@if ($belumDibayar->isNotEmpty())
<div class="lb-panel c-amber mb-4" style="height:auto">
    <div class="lb-panel-head">
        <h5 class="lb-panel-title">
            <span class="lb-dot-icon"><i class="bi bi-exclamation-diamond"></i></span>
            <span>Sesi Selesai, Belum Dibayar<br><span class="lb-panel-sub">Total tagihan {{ $rp($totalTagihan) }}</span></span>
        </h5>
        <a href="{{ route('admin.pembayaran.create') }}" class="lb-link no-print">Catat pembayaran <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="table-responsive">
        <table class="table-custom">
            <thead><tr><th>Tanggal Sesi</th><th>Kode</th><th>Pasien</th><th>Paket</th><th class="text-end">Tagihan</th><th class="no-print"></th></tr></thead>
            <tbody>
            @foreach ($belumDibayar as $r)
                <tr>
                    <td>{{ $r->tanggal_praktik->translatedFormat('d M Y') }}</td>
                    <td><span class="lb-badge c-indigo">{{ $r->kode_booking }}</span></td>
                    <td class="fw-semibold">{{ $r->pasien->user->nama_lengkap }}</td>
                    <td>{{ $r->paket->nama_paket }}</td>
                    <td class="text-end fw-bold" style="color: var(--lb-rose)">{{ $rp($r->paket->harga) }}</td>
                    <td class="text-center no-print"><a href="{{ route('admin.pembayaran.create', ['reservasi' => $r->id]) }}" class="table-btn-action" title="Catat pembayaran"><i class="bi bi-wallet2"></i></a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- Rincian transaksi --}}
<div class="lb-panel c-teal" style="height:auto">
    <div class="lb-panel-head">
        <h5 class="lb-panel-title">
            <span class="lb-dot-icon"><i class="bi bi-journal-text"></i></span>
            Rincian Transaksi
        </h5>
        @if ($transaksi->total() > 0)
            <span class="lb-panel-sub">{{ $transaksi->total() }} transaksi</span>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table-custom">
            <thead><tr><th>Tanggal Bayar</th><th>Kode</th><th>Pasien</th><th>Paket</th><th>Metode</th><th class="text-end">Total</th><th>Dicatat Oleh</th></tr></thead>
            <tbody>
            @forelse ($transaksi as $t)
                @php $kode = $t->metode_pembayaran; @endphp
                <tr>
                    <td class="text-nowrap">{{ $t->tanggal_bayar?->translatedFormat('d M Y H:i') }}</td>
                    <td><a href="{{ route('admin.pembayaran.show', $t) }}" class="lb-badge c-indigo text-decoration-none">{{ $t->reservasi->kode_booking }}</a></td>
                    <td class="fw-semibold">{{ $t->reservasi->pasien->user->nama_lengkap }}</td>
                    <td>{{ $t->reservasi->paket->nama_paket }}</td>
                    <td><span class="lb-badge {{ $metodeWarna[$kode] ?? 'c-indigo' }}"><i class="bi {{ $metodeIkon[$kode] ?? 'bi-wallet' }}"></i> {{ $metodeLabel[$kode] ?? ucfirst($kode) }}</span></td>
                    <td class="text-end fw-bold" style="color: #047857">{{ $rp($t->total_bayar) }}</td>
                    <td>{{ $t->verifikator?->nama_lengkap ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">
                    <div class="lb-empty c-teal">
                        <div class="lb-empty-icon"><i class="bi bi-inbox"></i></div>
                        <div class="lb-empty-title">Tidak ada transaksi</div>
                        <p>Belum ada transaksi lunas pada periode ini.</p>
                    </div>
                </td></tr>
            @endforelse
            </tbody>
            @if ($transaksi->total() > 0)
            <tfoot>
                <tr><th colspan="5" class="text-end">Total periode</th><th class="text-end" style="color: #047857">{{ $rp($ringkasan['total']) }}</th><th></th></tr>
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
    (function () {
        var rupiah = function (v) { return 'Rp ' + Math.round(v).toLocaleString('id-ID'); };
        var ringkas = function (v) { return v >= 1000000 ? 'Rp ' + (v / 1000000).toLocaleString('id-ID') + ' jt' : (v >= 1000 ? 'Rp ' + Math.round(v / 1000) + ' rb' : 'Rp ' + Math.round(v)); };

        new ApexCharts(document.getElementById('grafik-pendapatan'), {
            chart: { type: 'area', height: 320, toolbar: { show: false }, fontFamily: 'inherit', zoom: { enabled: false } },
            series: [{ name: 'Pendapatan', data: @json($grafik['nilai']) }],
            colors: ['#10B981'],
            stroke: { curve: 'smooth', width: 3 },
            fill: { type: 'gradient', gradient: { type: 'vertical', shadeIntensity: 1, gradientToColors: ['#0EA5E9'], opacityFrom: .5, opacityTo: .04, stops: [0, 100] } },
            markers: { size: 0, hover: { size: 6 } },
            xaxis: { categories: @json($grafik['label']), tickAmount: 12, labels: { rotate: -45 }, axisBorder: { show: false }, axisTicks: { show: false } },
            yaxis: { min: 0, labels: { formatter: ringkas } },
            grid: { borderColor: '#EEF2F1', strokeDashArray: 4 },
            dataLabels: { enabled: false },
            tooltip: { y: { formatter: rupiah } }
        }).render();

        @if ($perMetode->isNotEmpty())
        new ApexCharts(document.getElementById('grafik-metode'), {
            chart: { type: 'donut', height: 230, fontFamily: 'inherit' },
            series: @json($perMetode->map(fn ($m) => (float) $m->total)->values()),
            labels: @json($perMetode->map(fn ($m) => $metodeLabel[$m->metode_pembayaran] ?? ucfirst($m->metode_pembayaran))->values()),
            colors: @json($perMetode->map(fn ($m) => $metodeHex[$m->metode_pembayaran] ?? '#6366F1')->values()),
            legend: { show: false },
            dataLabels: { enabled: false },
            stroke: { width: 3, colors: ['#fff'] },
            plotOptions: { pie: { donut: { size: '70%', labels: { show: true,
                value: { formatter: function (v) { return ringkas(parseFloat(v)); }, fontWeight: 700 },
                total: { show: true, label: 'Total', formatter: function () { return ringkas({{ (float) $ringkasan['total'] }}); } } } } } },
            tooltip: { y: { formatter: rupiah } }
        }).render();
        @endif
    })();
</script>
@endpush
@endif

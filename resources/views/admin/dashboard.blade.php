@extends('layouts.spark')

@section('title', 'Dashboard Admin')
@section('page_title', 'Dashboard')
@section('page_subtitle', 'Ringkasan operasional klinik hari ini, '.now()->translatedFormat('l, d F Y'))

@push('styles')
<link rel="stylesheet" href="{{ asset('spark/assets/libs/apexcharts/apexcharts.css') }}">
<link rel="stylesheet" href="{{ asset('spark/assets/css/admin-colorful.css') }}">
@endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $jam = (int) now()->format('H');
    $sapaan = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
    $namaAdmin = auth()->user()->nama_lengkap ?? 'Admin';
    $warnaAvatar = ['c-emerald', 'c-sky', 'c-violet', 'c-amber', 'c-rose', 'c-teal'];
    $inisial = fn ($nama) => collect(explode(' ', trim($nama)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('') ?: '?';

    $tiles = [
        ['Antrean Hari Ini', $stat['antrean_hari_ini'], 'bi-list-ol', 'c-sky', route('admin.antrean.index'), 'Lihat antrean'],
        ['Sesi Belum Dibayar', $stat['belum_dibayar'], 'bi-hourglass-split', 'c-amber', route('admin.pembayaran.create'), 'Catat pembayaran'],
        ['Pasien Terdaftar', $stat['pasien'], 'bi-people', 'c-violet', route('admin.pasien.index'), 'Data pasien'],
        ['Terapis Aktif', $stat['terapis'], 'bi-person-heart', 'c-rose', route('admin.terapis.index'), 'Kelola terapis'],
        ['Paket Dipublish', $stat['paket'], 'bi-box-seam', 'c-teal', route('admin.paket.index'), 'Kelola paket'],
    ];

    $statusWarna = [
        'menunggu_pembayaran' => 'c-amber',
        'terjadwal' => 'c-sky',
        'berlangsung' => 'c-violet',
        'selesai' => 'c-emerald',
    ];
    $hitungStatus = $antreanHariIni->countBy('status_antrean');
    $totalMingguIni = array_sum($grafik['nilai']);
@endphp

{{-- Banner sambutan --}}
<div class="lb-hero mb-4">
    <div class="row g-4 align-items-center">
        <div class="col-lg-7">
            <span class="lb-hero-eyebrow"><i class="bi bi-stars"></i> {{ now()->translatedFormat('l, d F Y') }}</span>
            <h2>{{ $sapaan }}, {{ $namaAdmin }} 👋</h2>
            <p>
                @if ($stat['antrean_hari_ini'] > 0)
                    Ada <strong class="text-white">{{ $stat['antrean_hari_ini'] }} antrean</strong> hari ini
                @else
                    Belum ada antrean hari ini
                @endif
                @if ($stat['belum_dibayar'] > 0)
                    dan <strong class="text-white">{{ $stat['belum_dibayar'] }} sesi</strong> menunggu pembayaran.
                @else
                    dan semua sesi selesai sudah dibayar.
                @endif
            </p>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <a href="{{ route('admin.antrean.index') }}" class="lb-quick is-primary"><i class="bi bi-list-check"></i> Kelola Antrean</a>
                <a href="{{ route('admin.pembayaran.create') }}" class="lb-quick"><i class="bi bi-wallet2"></i> Catat Pembayaran</a>
                <a href="{{ route('admin.laporan.index') }}" class="lb-quick"><i class="bi bi-graph-up-arrow"></i> Laporan Keuangan</a>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="lb-hero-panel">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="lb-hero-label">Pendapatan bulan ini</div>
                    <i class="bi bi-cash-coin fs-4" style="color: var(--brand-lime)"></i>
                </div>
                <div class="lb-hero-amount mt-1">{{ $rp($stat['pendapatan_bulan_ini']) }}</div>
                <div class="lb-hero-label mt-2">
                    <i class="bi bi-calendar-week"></i> 7 hari terakhir: <strong class="text-white">{{ $rp($totalMingguIni) }}</strong>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Tile statistik --}}
<div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xxl-5 g-4 mb-4">
    @foreach ($tiles as [$label, $nilai, $ikon, $warna, $url, $aksi])
        <div class="col">
            <a href="{{ $url }}" class="lb-tile {{ $warna }}">
                <span class="lb-tile-icon"><i class="bi {{ $ikon }}"></i></span>
                <div class="lb-tile-label">{{ $label }}</div>
                <div class="lb-tile-value">{{ number_format($nilai, 0, ',', '.') }}</div>
                <div class="lb-tile-foot">{{ $aksi }} <i class="bi bi-arrow-right-short"></i></div>
            </a>
        </div>
    @endforeach
</div>

{{-- Grafik & status --}}
<div class="row g-4 mb-4">
    <div class="col-xl-8">
        <div class="lb-panel c-emerald">
            <div class="lb-panel-head">
                <h5 class="lb-panel-title">
                    <span class="lb-dot-icon"><i class="bi bi-graph-up"></i></span>
                    <span>Pendapatan 7 Hari Terakhir<br><span class="lb-panel-sub">Hanya pembayaran berstatus lunas</span></span>
                </h5>
                <a href="{{ route('admin.laporan.index') }}" class="lb-link">Detail <i class="bi bi-arrow-right"></i></a>
            </div>
            <div id="grafik-dashboard"></div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="lb-panel c-violet">
            <div class="lb-panel-head">
                <h5 class="lb-panel-title">
                    <span class="lb-dot-icon"><i class="bi bi-pie-chart"></i></span>
                    <span>Status Antrean<br><span class="lb-panel-sub">Hari ini</span></span>
                </h5>
            </div>
            <div class="lb-status-grid">
                @foreach ($statusWarna as $kode => $warna)
                    <div class="lb-status-box {{ $warna }}">
                        <div class="n">{{ $hitungStatus[$kode] ?? 0 }}</div>
                        <div class="t">{{ \App\Models\ReservasiAntrean::STATUS[$kode] ?? ucfirst($kode) }}</div>
                    </div>
                @endforeach
            </div>
            @php $totalAntrean = max($antreanHariIni->count(), 1); @endphp
            <div class="lb-bar d-flex mt-4" style="height: 12px;">
                @foreach ($statusWarna as $kode => $warna)
                    @if (($hitungStatus[$kode] ?? 0) > 0)
                        <span class="{{ $warna }}" style="width: {{ $hitungStatus[$kode] / $totalAntrean * 100 }}%; border-radius: 0;"></span>
                    @endif
                @endforeach
            </div>
            <div class="lb-panel-sub mt-2">Total {{ $antreanHariIni->count() }} antrean aktif hari ini</div>
        </div>
    </div>
</div>

{{-- Antrean & tagihan --}}
<div class="row g-4">
    <div class="col-xl-8">
        <div class="lb-panel c-sky">
            <div class="lb-panel-head">
                <h5 class="lb-panel-title">
                    <span class="lb-dot-icon"><i class="bi bi-people-fill"></i></span>
                    Antrean Hari Ini
                </h5>
                <a href="{{ route('admin.antrean.index') }}" class="lb-link">Semua antrean <i class="bi bi-arrow-right"></i></a>
            </div>
            @if ($antreanHariIni->isEmpty())
                <div class="lb-empty c-sky">
                    <div class="lb-empty-icon"><i class="bi bi-calendar2-check"></i></div>
                    <div class="lb-empty-title">Belum ada antrean hari ini</div>
                    <p>Antrean baru akan muncul di sini setelah pasien melakukan reservasi.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead><tr><th>No</th><th>Jam</th><th>Pasien</th><th>Paket</th><th>Terapis</th><th>Status</th></tr></thead>
                        <tbody>
                        @foreach ($antreanHariIni as $r)
                            @php $namaPasien = $r->pasien?->user?->nama_lengkap ?? '-'; @endphp
                            <tr>
                                <td><span class="lb-num">#{{ $r->nomor_antrean }}</span></td>
                                <td class="text-nowrap"><i class="bi bi-clock text-muted me-1"></i>{{ $r->jam }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="lb-avatar {{ $warnaAvatar[$loop->index % count($warnaAvatar)] }}" style="width:32px;height:32px;font-size:.75rem;border-radius:10px;">{{ $inisial($namaPasien) }}</span>
                                        <span class="fw-semibold">{{ $namaPasien }}</span>
                                    </div>
                                </td>
                                <td>{{ $r->paket?->nama_paket ?? '-' }}</td>
                                <td>{{ $r->terapis?->user?->nama_lengkap ?? '-' }}</td>
                                <td>@include('partials.spark.status-badge', ['status' => $r->status_antrean])</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="col-xl-4">
        <div class="lb-panel c-amber">
            <div class="lb-panel-head">
                <h5 class="lb-panel-title">
                    <span class="lb-dot-icon"><i class="bi bi-receipt-cutoff"></i></span>
                    <span>Belum Dibayar<br><span class="lb-panel-sub">Sesi selesai tanpa pembayaran lunas</span></span>
                </h5>
            </div>
            @forelse ($menungguBayar as $r)
                @php $namaPasien = $r->pasien?->user?->nama_lengkap ?? '(data pasien tidak ditemukan)'; @endphp
                <a href="{{ route('admin.pembayaran.create', ['reservasi' => $r->id]) }}" class="lb-list-item">
                    <span class="lb-avatar {{ $warnaAvatar[$loop->index % count($warnaAvatar)] }}">{{ $inisial($namaPasien) }}</span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold text-truncate">{{ $namaPasien }}</div>
                        <div class="small text-muted text-truncate">{{ $r->paket?->nama_paket ?? '-' }} &middot; {{ $r->tanggal_praktik->translatedFormat('d M') }} {{ $r->jam }}</div>
                    </div>
                    <span class="lb-amount">{{ $rp($r->paket?->harga ?? 0) }}</span>
                </a>
            @empty
                <div class="lb-empty c-emerald">
                    <div class="lb-empty-icon"><i class="bi bi-check2-circle"></i></div>
                    <div class="lb-empty-title">Semua beres!</div>
                    <p>Semua sesi yang selesai sudah dibayar.</p>
                </div>
            @endforelse
            <a href="{{ route('admin.pembayaran.create') }}" class="lb-btn-dark w-100 mt-3">
                <i class="bi bi-plus-circle"></i> Catat pembayaran
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('spark/assets/libs/apexcharts/apexcharts.min.js') }}"></script>
<script>
    (function () {
        var rupiah = function (v) { return 'Rp ' + Math.round(v).toLocaleString('id-ID'); };
        new ApexCharts(document.getElementById('grafik-dashboard'), {
            chart: { type: 'area', height: 290, toolbar: { show: false }, fontFamily: 'inherit', zoom: { enabled: false } },
            series: [{ name: 'Pendapatan', data: @json($grafik['nilai']) }],
            colors: ['#10B981'],
            stroke: { curve: 'smooth', width: 3 },
            fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: .45, opacityTo: .03, stops: [0, 95] } },
            markers: { size: 5, colors: ['#fff'], strokeColors: '#10B981', strokeWidth: 3, hover: { size: 7 } },
            xaxis: { categories: @json($grafik['label']), axisBorder: { show: false }, axisTicks: { show: false } },
            yaxis: { min: 0, forceNiceScale: true, labels: { formatter: function (v) { return v >= 1000000 ? 'Rp ' + (v / 1000000).toLocaleString('id-ID') + ' jt' : (v >= 1000 ? 'Rp ' + Math.round(v / 1000) + ' rb' : 'Rp ' + Math.round(v)); } } },
            grid: { borderColor: '#EEF2F1', strokeDashArray: 4 },
            dataLabels: { enabled: false },
            tooltip: { y: { formatter: rupiah } }
        }).render();
    })();
</script>
@endpush

@extends('layouts.spark')

@section('title', 'Dashboard Terapis')
@section('page_title', 'Dashboard')
@section('page_subtitle', 'Ringkasan jadwal praktik Anda, '.now()->translatedFormat('l, d F Y'))

@push('styles')
<link rel="stylesheet" href="{{ asset('spark/assets/libs/apexcharts/apexcharts.css') }}">
<link rel="stylesheet" href="{{ asset('spark/assets/css/admin-colorful.css') }}">
@endpush

@section('content')
@php
    $jam = (int) now()->format('H');
    $sapaan = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
    $warna = ['c-emerald', 'c-sky', 'c-violet', 'c-amber', 'c-rose', 'c-teal', 'c-indigo'];
    $inisial = fn ($nama) => collect(explode(' ', trim($nama)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('') ?: '?';
    $statusWarna = ['menunggu_pembayaran' => 'c-amber', 'terjadwal' => 'c-sky', 'berlangsung' => 'c-violet', 'selesai' => 'c-emerald'];
    $hariIniNama = \App\Models\JadwalPraktikTerapis::HARI[now()->dayOfWeekIso - 1];
    $maksPaket = max($paketFavorit->max('jumlah') ?? 0, 1);

    $tiles = [
        ['Sesi Hari Ini', $stat['hari_ini'], 'bi-calendar-day', 'c-sky', 'pasien terjadwal hari ini'],
        ['Sesi Minggu Ini', $stat['minggu_ini'], 'bi-calendar-week', 'c-violet', 'Senin – Minggu'],
        ['Selesai Bulan Ini', $stat['selesai_bulan_ini'], 'bi-check2-circle', 'c-emerald', now()->translatedFormat('F Y')],
        ['Pasien Ditangani', $stat['total_pasien'], 'bi-people', 'c-rose', 'pasien unik (sepanjang waktu)'],
    ];
@endphp

{{-- Banner sambutan --}}
<div class="lb-hero mb-4">
    <div class="row g-4 align-items-center">
        <div class="col-lg-7">
            <div class="d-flex align-items-center gap-3">
                <img src="{{ auth()->user()->avatar_url }}" alt="" class="lb-hero-avatar">
                <div>
                    <span class="lb-hero-eyebrow"><i class="bi bi-stars"></i> {{ $terapis->spesialisasi ?? 'Terapis' }}</span>
                    <h2 class="mb-1">{{ $sapaan }}, {{ auth()->user()->nama_lengkap }}</h2>
                </div>
            </div>
            <p class="mt-3">
                @if ($stat['hari_ini'] > 0)
                    Anda memiliki <strong class="text-white">{{ $stat['hari_ini'] }} sesi</strong> hari ini. Semangat membantu pasien pulih! 💪
                @else
                    Tidak ada sesi hari ini. Waktu yang pas untuk beristirahat sejenak. 🌿
                @endif
            </p>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <a href="{{ route('terapis.jadwal.index') }}" class="lb-quick is-primary"><i class="bi bi-calendar-check"></i> Lihat Jadwal Saya</a>
                <a href="{{ route('terapis.profil.edit') }}" class="lb-quick"><i class="bi bi-person-circle"></i> Profil Saya</a>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="lb-hero-panel">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="lb-hero-label">{{ $berikutnya?->status_antrean === 'berlangsung' ? 'Sedang berlangsung' : 'Sesi berikutnya' }}</div>
                    <i class="bi bi-alarm fs-4" style="color: var(--brand-lime)"></i>
                </div>
                @if ($berikutnya)
                    <div class="lb-hero-amount mt-1" style="font-size: 2rem">{{ substr($berikutnya->jam_mulai, 0, 5) }}</div>
                    <div class="text-white fw-semibold mt-1">{{ $berikutnya->pasien?->user?->nama_lengkap ?? '-' }}</div>
                    <div class="lb-hero-label mt-1">
                        <i class="bi bi-box-seam"></i> {{ $berikutnya->paket?->nama_paket }}
                        &middot; <i class="bi bi-calendar-event"></i> {{ $berikutnya->tanggal_praktik->isToday() ? 'Hari ini' : $berikutnya->tanggal_praktik->translatedFormat('D, d M') }}
                    </div>
                    <a href="{{ route('terapis.jadwal.show', $berikutnya) }}" class="lb-quick mt-3"><i class="bi bi-eye"></i> Detail sesi</a>
                @else
                    <div class="lb-hero-amount mt-1" style="font-size: 1.5rem">Belum ada</div>
                    <div class="lb-hero-label mt-1">Sesi baru akan muncul otomatis saat pasien melakukan reservasi.</div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Tile statistik --}}
<div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-4 mb-4">
    @foreach ($tiles as [$label, $nilai, $ikon, $w, $ket])
        <div class="col">
            <div class="lb-tile {{ $w }}">
                <span class="lb-tile-icon"><i class="bi {{ $ikon }}"></i></span>
                <div class="lb-tile-label">{{ $label }}</div>
                <div class="lb-tile-value">{{ number_format($nilai, 0, ',', '.') }}</div>
                <div class="lb-tile-foot">{{ $ket }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4 mb-4">
    {{-- Timeline hari ini --}}
    <div class="col-xl-7">
        <div class="lb-panel c-sky">
            <div class="lb-panel-head">
                <h5 class="lb-panel-title">
                    <span class="lb-dot-icon"><i class="bi bi-clock-history"></i></span>
                    <span>Sesi Hari Ini<br><span class="lb-panel-sub">{{ now()->translatedFormat('l, d F Y') }}</span></span>
                </h5>
                <a href="{{ route('terapis.jadwal.index', ['tanggal' => today()->toDateString()]) }}" class="lb-link">Lihat tabel <i class="bi bi-arrow-right"></i></a>
            </div>
            @forelse ($hariIni as $r)
                @php $nama = $r->pasien?->user?->nama_lengkap ?? '-'; $w = $statusWarna[$r->status_antrean] ?? 'c-indigo'; @endphp
                <a href="{{ route('terapis.jadwal.show', $r) }}" class="lb-timeline {{ $w }}">
                    <div class="lb-timeline-time">
                        <strong>{{ substr($r->jam_mulai, 0, 5) }}</strong>
                        <span>{{ substr($r->jam_selesai, 0, 5) }}</span>
                    </div>
                    <div class="lb-timeline-dot"></div>
                    <div class="lb-timeline-card">
                        <span class="lb-avatar {{ $warna[$loop->index % count($warna)] }}">{{ $inisial($nama) }}</span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-truncate">{{ $nama }}</div>
                            <div class="small text-muted text-truncate">{{ $r->paket?->nama_paket }} &middot; Antrean #{{ $r->nomor_antrean }}</div>
                        </div>
                        <span class="lb-badge">{{ \App\Models\ReservasiAntrean::STATUS[$r->status_antrean] ?? $r->status_antrean }}</span>
                    </div>
                </a>
            @empty
                <div class="lb-empty c-sky">
                    <div class="lb-empty-icon"><i class="bi bi-cup-hot"></i></div>
                    <div class="lb-empty-title">Tidak ada sesi hari ini</div>
                    <p>Nikmati waktu luang Anda.</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Beban jadwal 7 hari --}}
    <div class="col-xl-5">
        <div class="lb-panel c-violet">
            <div class="lb-panel-head">
                <h5 class="lb-panel-title">
                    <span class="lb-dot-icon"><i class="bi bi-bar-chart"></i></span>
                    <span>Beban Jadwal<br><span class="lb-panel-sub">Jumlah sesi 7 hari ke depan</span></span>
                </h5>
            </div>
            <div id="grafik-beban"></div>
        </div>
    </div>
</div>

<div class="row g-4">
    {{-- Mendatang --}}
    <div class="col-xl-5">
        <div class="lb-panel c-amber">
            <div class="lb-panel-head">
                <h5 class="lb-panel-title">
                    <span class="lb-dot-icon"><i class="bi bi-calendar2-week"></i></span>
                    Jadwal Mendatang
                </h5>
                <a href="{{ route('terapis.jadwal.index') }}" class="lb-link">Semua <i class="bi bi-arrow-right"></i></a>
            </div>
            @forelse ($mendatang as $r)
                <a href="{{ route('terapis.jadwal.show', $r) }}" class="lb-list-item">
                    <div class="lb-date {{ $warna[$loop->index % count($warna)] }}">
                        <span>{{ $r->tanggal_praktik->translatedFormat('M') }}</span>
                        <strong>{{ $r->tanggal_praktik->format('d') }}</strong>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold text-truncate">{{ $r->pasien?->user?->nama_lengkap ?? '-' }}</div>
                        <div class="small text-muted text-truncate">{{ $r->tanggal_praktik->translatedFormat('l') }} &middot; {{ $r->jam }} &middot; {{ $r->paket?->nama_paket }}</div>
                    </div>
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>
            @empty
                <div class="lb-empty c-amber">
                    <div class="lb-empty-icon"><i class="bi bi-calendar-x"></i></div>
                    <div class="lb-empty-title">Belum ada jadwal mendatang</div>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Paket favorit --}}
    <div class="col-md-6 col-xl-4">
        <div class="lb-panel c-emerald">
            <div class="lb-panel-head">
                <h5 class="lb-panel-title">
                    <span class="lb-dot-icon"><i class="bi bi-award"></i></span>
                    <span>Paket Paling Sering<br><span class="lb-panel-sub">Dari sesi yang sudah selesai</span></span>
                </h5>
            </div>
            @forelse ($paketFavorit as $p)
                <div class="lb-bar-row {{ $warna[$loop->index % count($warna)] }}">
                    <div class="lb-bar-top">
                        <span class="lb-bar-name text-truncate">{{ $p->nama_paket }}</span>
                        <span class="lb-bar-meta"><strong class="text-dark">{{ $p->jumlah }}</strong> sesi</span>
                    </div>
                    <div class="lb-bar"><span style="width: {{ $p->jumlah / $maksPaket * 100 }}%"></span></div>
                </div>
            @empty
                <div class="lb-empty c-emerald">
                    <div class="lb-empty-icon"><i class="bi bi-box2-heart"></i></div>
                    <div class="lb-empty-title">Belum ada data</div>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Jam praktik --}}
    <div class="col-md-6 col-xl-3">
        <div class="lb-panel c-teal">
            <div class="lb-panel-head">
                <h5 class="lb-panel-title">
                    <span class="lb-dot-icon"><i class="bi bi-clock"></i></span>
                    Jam Praktik
                </h5>
            </div>
            @forelse ($jamPraktik as $hari => $daftar)
                <div class="lb-day {{ $hari === $hariIniNama ? 'is-today' : '' }}">
                    <span class="lb-day-name">{{ $hari }}</span>
                    <span class="lb-day-time">
                        @foreach ($daftar as $j)
                            {{ substr($j->jam_mulai, 0, 5) }}–{{ substr($j->jam_selesai, 0, 5) }}@if (! $loop->last), @endif
                        @endforeach
                    </span>
                </div>
            @empty
                <p class="text-muted mb-0 small">Admin belum mengatur jam praktik Anda.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('spark/assets/libs/apexcharts/apexcharts.min.js') }}"></script>
<script>
    new ApexCharts(document.getElementById('grafik-beban'), {
        chart: { type: 'bar', height: 300, toolbar: { show: false }, fontFamily: 'inherit' },
        series: [{ name: 'Sesi', data: @json($grafik['nilai']) }],
        colors: ['#8B5CF6', '#0EA5E9', '#10B981', '#F59E0B', '#F43F5E', '#14B8A6', '#6366F1'],
        plotOptions: { bar: { distributed: true, borderRadius: 8, columnWidth: '55%' } },
        legend: { show: false },
        dataLabels: { enabled: true, style: { fontSize: '12px', fontWeight: 700 }, offsetY: -2 },
        xaxis: { categories: @json($grafik['label']), labels: { rotate: -30, style: { fontSize: '11px' } }, axisBorder: { show: false }, axisTicks: { show: false } },
        yaxis: { min: 0, forceNiceScale: true, labels: { formatter: function (v) { return Math.round(v); } } },
        grid: { borderColor: '#EEF2F1', strokeDashArray: 4 },
        tooltip: { y: { formatter: function (v) { return v + ' sesi'; } } }
    }).render();
</script>
@endpush

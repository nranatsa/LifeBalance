@extends('layouts.hopewell')

@section('title', 'Beranda')

@push('styles')
<link rel="stylesheet" href="{{ asset('hopewell/assets/pasien-colorful.css') }}">
@endpush

@section('content')
@php
    $user = auth()->user();
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $jam = (int) now()->format('H');
    $sapaan = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
    $terdekat = $reservasiMendatang->first();
    $warna = ['pc-sky', 'pc-violet', 'pc-amber', 'pc-rose', 'pc-teal'];
@endphp

<section class="pc-wrap">
    <div class="container">

        {{-- Hero --}}
        <div class="pc-hero" data-aos="fade-up">
            <div class="row g-4 align-items-center">
                <div class="col-lg-7">
                    <div class="d-flex align-items-center gap-3">
                        <img src="{{ $user->avatar_url }}" alt="" class="pc-hero-avatar">
                        <div>
                            <span class="pc-chip"><i class="bi bi-stars"></i> {{ now()->translatedFormat('l, d F Y') }}</span>
                            <h1 class="pc-hero-title">{{ $sapaan }}, {{ \Illuminate\Support\Str::of($user->nama_lengkap)->before(' ') }}! 👋</h1>
                        </div>
                    </div>
                    <p class="pc-hero-text">Pilih paket layanan yang Anda butuhkan. Sistem akan menentukan jadwal terdekat dan terapis yang tersedia untuk Anda.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('pasien.reservasi.create') }}" class="pc-btn pc-btn-light"><i class="bi bi-plus-circle"></i> Buat Reservasi</a>
                        <a href="{{ route('pasien.reservasi.index') }}" class="pc-btn pc-btn-ghost"><i class="bi bi-calendar2-week"></i> Reservasi Saya</a>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="pc-next">
                        <div class="pc-next-label"><i class="bi bi-alarm"></i> Jadwal terdekat</div>
                        @if ($terdekat)
                            <a href="{{ route('pasien.reservasi.show', $terdekat) }}" class="pc-next-body">
                                <div class="pc-next-date">
                                    <span>{{ $terdekat->tanggal_praktik->translatedFormat('M') }}</span>
                                    <strong>{{ $terdekat->tanggal_praktik->format('d') }}</strong>
                                </div>
                                <div class="min-w-0">
                                    <div class="pc-next-title">{{ $terdekat->paket?->nama_paket ?? '-' }}</div>
                                    <div class="pc-next-meta"><i class="bi bi-calendar-event"></i> {{ $terdekat->tanggal_praktik->isToday() ? 'Hari ini' : $terdekat->tanggal_praktik->translatedFormat('l') }} &middot; {{ $terdekat->jam }}</div>
                                    <div class="pc-next-meta"><i class="bi bi-person-heart"></i> {{ $terdekat->terapis?->user?->nama_lengkap ?? '-' }}</div>
                                    <div class="pc-next-meta"><i class="bi bi-hash"></i> Antrean {{ $terdekat->nomor_antrean }}</div>
                                </div>
                            </a>
                        @else
                            <div class="pc-next-empty">
                                <i class="bi bi-calendar-plus"></i>
                                <div>Belum ada jadwal. Yuk buat reservasi pertama Anda!</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Statistik --}}
        <div class="row g-3 g-lg-4 mt-1">
            <div class="col-6 col-lg-3" data-aos="fade-up">
                <a href="{{ route('pasien.reservasi.index') }}" class="pc-stat pc-sky">
                    <span class="pc-stat-icon"><i class="bi bi-calendar-check"></i></span>
                    <div class="pc-stat-value">{{ $stat['jadwal_aktif'] }}</div>
                    <div class="pc-stat-label">Jadwal aktif</div>
                </a>
            </div>
            <div class="col-6 col-lg-3" data-aos="fade-up" data-aos-delay="50">
                <a href="{{ route('pasien.reservasi.index') }}" class="pc-stat pc-emerald">
                    <span class="pc-stat-icon"><i class="bi bi-patch-check"></i></span>
                    <div class="pc-stat-value">{{ $stat['sesi_selesai'] }}</div>
                    <div class="pc-stat-label">Sesi selesai</div>
                </a>
            </div>
            <div class="col-6 col-lg-3" data-aos="fade-up" data-aos-delay="100">
                <a href="{{ route('pasien.pembayaran.index') }}" class="pc-stat pc-amber">
                    <span class="pc-stat-icon"><i class="bi bi-receipt"></i></span>
                    <div class="pc-stat-value">{{ $rp($stat['tagihan']) }}</div>
                    <div class="pc-stat-label">Tagihan ({{ $stat['jumlah_tagihan'] }} sesi)</div>
                </a>
            </div>
            <div class="col-6 col-lg-3" data-aos="fade-up" data-aos-delay="150">
                <a href="{{ route('pasien.pembayaran.index') }}" class="pc-stat pc-violet">
                    <span class="pc-stat-icon"><i class="bi bi-wallet2"></i></span>
                    <div class="pc-stat-value">{{ $rp($stat['total_dibayar']) }}</div>
                    <div class="pc-stat-label">Total sudah dibayar</div>
                </a>
            </div>
        </div>

        @if ($stat['jumlah_tagihan'] > 0)
            <div class="pc-alert mt-4" data-aos="fade-up">
                <span class="pc-alert-icon"><i class="bi bi-exclamation-circle"></i></span>
                <div class="flex-grow-1">
                    <strong>Ada {{ $stat['jumlah_tagihan'] }} sesi yang belum dibayar.</strong>
                    <div class="small">Silakan lakukan pembayaran sebesar {{ $rp($stat['tagihan']) }} di kasir klinik atau lihat detailnya di halaman pembayaran.</div>
                </div>
                <a href="{{ route('pasien.pembayaran.index') }}" class="pc-btn pc-btn-amber">Lihat <i class="bi bi-arrow-right"></i></a>
            </div>
        @endif

        {{-- Jadwal & riwayat --}}
        <div class="row g-4 mt-1">
            <div class="col-lg-7" data-aos="fade-up">
                <div class="pc-panel">
                    <div class="pc-panel-head">
                        <h5><span class="pc-panel-icon pc-sky"><i class="bi bi-calendar2-week"></i></span> Jadwal Mendatang</h5>
                        <a href="{{ route('pasien.reservasi.index') }}" class="pc-link">Semua <i class="bi bi-arrow-right"></i></a>
                    </div>
                    @forelse ($reservasiMendatang as $r)
                        <a href="{{ route('pasien.reservasi.show', $r) }}" class="pc-item">
                            <div class="pc-date {{ $warna[$loop->index % count($warna)] }}">
                                <span>{{ $r->tanggal_praktik->translatedFormat('M') }}</span>
                                <strong>{{ $r->tanggal_praktik->format('d') }}</strong>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-bold text-dark text-truncate">{{ $r->paket?->nama_paket ?? '-' }}</div>
                                <div class="small text-muted text-truncate">
                                    <i class="bi bi-clock"></i> {{ $r->tanggal_praktik->translatedFormat('l') }}, {{ $r->jam }}
                                    &middot; <i class="bi bi-person-heart"></i> {{ $r->terapis?->user?->nama_lengkap ?? '-' }}
                                </div>
                            </div>
                            @include('partials.hopewell.status-badge', ['status' => $r->status_antrean])
                        </a>
                    @empty
                        <div class="pc-empty">
                            <span class="pc-empty-icon pc-sky"><i class="bi bi-calendar-heart"></i></span>
                            <div class="fw-bold text-dark">Belum ada jadwal mendatang</div>
                            <p class="small text-muted mb-3">Pilih paket di bawah untuk membuat reservasi.</p>
                            <a href="{{ route('pasien.reservasi.create') }}" class="btn-hw-primary">Buat Reservasi <i class="bi bi-arrow-right"></i></a>
                        </div>
                    @endforelse
                </div>
            </div>
            <div class="col-lg-5" data-aos="fade-up" data-aos-delay="80">
                <div class="pc-panel">
                    <div class="pc-panel-head">
                        <h5><span class="pc-panel-icon pc-emerald"><i class="bi bi-clock-history"></i></span> Riwayat Sesi</h5>
                    </div>
                    @forelse ($riwayat as $r)
                        <a href="{{ route('pasien.reservasi.show', $r) }}" class="pc-history">
                            <span class="pc-history-dot"></span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold text-dark text-truncate">{{ $r->paket?->nama_paket ?? '-' }}</div>
                                <div class="small text-muted">{{ $r->tanggal_praktik->translatedFormat('d M Y') }} &middot; {{ $r->terapis?->user?->nama_lengkap ?? '-' }}</div>
                            </div>
                            <i class="bi bi-check-circle-fill text-success"></i>
                        </a>
                    @empty
                        <div class="pc-empty">
                            <span class="pc-empty-icon pc-emerald"><i class="bi bi-journal-medical"></i></span>
                            <div class="fw-bold text-dark">Belum ada riwayat</div>
                            <p class="small text-muted mb-0">Sesi yang sudah selesai akan tampil di sini.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Paket layanan --}}
<section class="section-pad pc-paket-section">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <span class="eyebrow"><i class="bi bi-heart-pulse"></i> Paket Layanan</span>
            <h2 class="section-title mt-3" style="font-size:clamp(1.8rem,3.2vw,2.5rem);">Layanan yang tersedia</h2>
            <p class="text-muted mb-0">{{ $paket->count() }} paket siap membantu pemulihan Anda</p>
        </div>

        <div class="row g-4">
            @forelse ($paket as $p)
                <div class="col-md-6 col-lg-4 col-xl-3" data-aos="fade-up" data-aos-delay="{{ ($loop->index % 4) * 60 }}">
                    @include('partials.hopewell.paket-card', ['p' => $p, 'href' => route('pasien.reservasi.create', ['paket' => $p->id])])
                </div>
            @empty
                <div class="col-12 text-center text-muted">Belum ada paket layanan yang dipublikasikan.</div>
            @endforelse
        </div>
    </div>
</section>
@endsection

@extends('layouts.hopewell')

@section('title', 'Terapi Terjadwal Otomatis')
@section('main_class', '')
@section('alerts_class', 'container position-relative')

@section('content')

{{-- ============================ HERO ============================ --}}
<header class="hero" id="home">
    <div class="hero-glow"></div>
    <span class="blob blob-1"></span>
    <span class="blob blob-2"></span>
    <span class="blob blob-3"></span>
    <div class="container position-relative">
        <div class="row align-items-center g-5">
            <div class="col-lg-6" data-aos="fade-right">
                <span class="eyebrow"><i class="bi bi-stars"></i> Klinik Terapi Life Balance</span>
                <h1 class="hero-title mt-4">Pulih lebih terarah, <span class="accent-underline">jadwal<svg viewBox="0 0 200 14" preserveAspectRatio="none"><path d="M2 10 Q 50 2 100 8 T 198 6" stroke="#F59E0B" stroke-width="5" fill="none" stroke-linecap="round"/></svg></span> diatur otomatis.</h1>
                <p class="hero-lead mt-4">Pilih paket layanan dan tanggal yang Anda inginkan. Sistem langsung menampilkan terapis yang tersedia, tanpa antre telepon dan tanpa tebak-tebakan jam kosong.</p>
                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a href="{{ route('register') }}" class="btn-hw-primary">Daftar &amp; Reservasi <i class="bi bi-arrow-right"></i></a>
                    <a href="#layanan" class="btn-hw-outline"><i class="bi bi-grid"></i> Lihat Layanan</a>
                </div>
                <div class="d-flex align-items-center gap-3 mt-4 text-muted small">
                    <i class="bi bi-calendar-check fs-4" style="color:var(--clr-primary)"></i>
                    <span>Sudah punya akun? <a href="{{ route('login') }}" class="fw-semibold">Masuk di sini</a></span>
                </div>
            </div>

            <div class="col-lg-6" data-aos="fade-left" data-aos-delay="120">
                <div class="hero-media">
                    <div class="hero-media-frame hero-slider" id="hero-slider">
                        <div class="hero-slide-stage">
                            @foreach ($slides as $i => $slide)
                                <figure class="hero-slide {{ $i === 0 ? 'is-active' : '' }}" data-label="{{ $slide['label'] }}">
                                    <img src="{{ $slide['src'] }}" alt="{{ $slide['label'] }}" @if ($i > 0) loading="lazy" @endif>
                                </figure>
                            @endforeach
                            <span class="hero-slide-chip"><i class="bi bi-heart-pulse"></i> <span id="hero-slide-label">{{ $slides[0]['label'] ?? 'Life Balance' }}</span></span>
                        </div>

                        <div class="hero-slide-caption">
                            <div>
                                <div class="font-display fw-bold fs-5">Terapi yang tertata</div>
                                <div class="hero-slide-sub">Dari pilih paket sampai bertemu terapis</div>
                            </div>
                            @if (count($slides) > 1)
                                <div class="hero-slide-dots" role="tablist" aria-label="Pilih gambar">
                                    @foreach ($slides as $i => $slide)
                                        <button type="button" class="{{ $i === 0 ? 'is-active' : '' }}" data-slide="{{ $i }}" aria-label="Gambar {{ $i + 1 }}: {{ $slide['label'] }}"></button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="float-card float-card-1">
                        <span class="fc-icon"><i class="bi bi-person-heart"></i></span>
                        <div><div class="fc-val">{{ $stat['terapis'] }}</div><div class="fc-label">Terapis aktif</div></div>
                    </div>
                    <div class="float-card float-card-2">
                        <span class="fc-icon"><i class="bi bi-calendar2-check"></i></span>
                        <div><div class="fc-val">Otomatis</div><div class="fc-label">Jadwal &amp; terapis</div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

{{-- ============================ STATISTIK ============================ --}}
<section class="section-pad pt-0" id="statistik">
    <div class="container">
        <div class="stats-band" data-aos="zoom-in">
            <div class="row g-0">
                <div class="col-6 col-md-3 stat-item">
                    <div class="stat-num"><span class="counter" data-target="{{ $stat['terapis'] }}">0</span></div>
                    <div class="stat-label">Terapis</div>
                </div>
                <div class="col-6 col-md-3 stat-item">
                    <div class="stat-num"><span class="counter" data-target="{{ $stat['paket'] }}">0</span></div>
                    <div class="stat-label">Paket Layanan</div>
                </div>
                <div class="col-6 col-md-3 stat-item">
                    <div class="stat-num"><span class="counter" data-target="{{ $stat['pasien'] }}">0</span></div>
                    <div class="stat-label">Pasien Terdaftar</div>
                </div>
                <div class="col-6 col-md-3 stat-item">
                    <div class="stat-num"><span class="counter" data-target="{{ $stat['sesi_selesai'] }}">0</span></div>
                    <div class="stat-label">Sesi Terselesaikan</div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ============================ PAKET LAYANAN ============================ --}}
<section class="section-pad bg-white" id="layanan">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width:640px;" data-aos="fade-up">
            <span class="eyebrow"><i class="bi bi-heart-pulse"></i> Paket Layanan</span>
            <h2 class="section-title mt-3" style="font-size:clamp(1.8rem,3.2vw,2.5rem);">Pilih layanan yang Anda butuhkan</h2>
            <p class="section-sub mx-auto mt-2">Setiap paket sudah mencakup durasi sesi dan harga yang jelas. Terapis dipilihkan sistem sesuai tanggal Anda.</p>
        </div>

        <div class="row g-4">
            @forelse ($paket as $p)
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="{{ ($loop->index % 3) * 100 }}">
                    @include('partials.hopewell.paket-card', [
                        'p' => $p,
                        'href' => route('pasien.reservasi.create', ['paket' => $p->id]),
                        'label' => 'Reservasi Paket Ini',
                    ])
                </div>
            @empty
                <div class="col-12 text-center text-muted">Paket layanan segera hadir.</div>
            @endforelse
        </div>
    </div>
</section>

{{-- ============================ CARA KERJA ============================ --}}
<section class="section-pad" id="cara-kerja" style="background:var(--clr-bg);">
    <div class="container contact-card">
        <div class="text-center mx-auto mb-5" style="max-width:640px;" data-aos="fade-up">
            <span class="eyebrow"><i class="bi bi-signpost-split-fill"></i> Alur Sederhana</span>
            <h2 class="section-title mt-3" style="font-size:clamp(1.8rem,3.2vw,2.5rem);">Tiga langkah menuju sesi terapi</h2>
        </div>
        <div class="hiw-wrap">
            <div class="hiw-line"></div>
            <div class="row g-4">
                <div class="col-md-4 hiw-step" data-aos="fade-up">
                    <div class="hiw-num">1</div>
                    <h5 class="font-display fw-bold">Pilih Paket &amp; Tanggal</h5>
                    <p class="text-muted">Tentukan paket layanan, lalu pilih tanggal yang cocok langsung dari kalender.</p>
                </div>
                <div class="col-md-4 hiw-step" data-aos="fade-up" data-aos-delay="120">
                    <div class="hiw-num">2</div>
                    <h5 class="font-display fw-bold">Terapis Muncul Otomatis</h5>
                    <p class="text-muted">Sistem menampilkan terapis yang tersedia. Bila tanggal itu penuh, Anda akan diberi tahu dan bisa memilih tanggal lain.</p>
                </div>
                <div class="col-md-4 hiw-step" data-aos="fade-up" data-aos-delay="240">
                    <div class="hiw-num">3</div>
                    <h5 class="font-display fw-bold">Datang &amp; Bayar Setelah Sesi</h5>
                    <p class="text-muted">Jadwal langsung terkonfirmasi. Datang sesuai jadwal, dan pembayaran dilakukan di klinik setelah sesi selesai.</p>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ============================ TERAPIS ============================ --}}
<section class="section-pad" id="terapis">
    <div class="container">
        <div class="text-center mx-auto mb-5" style="max-width:640px;" data-aos="fade-up">
            <span class="eyebrow"><i class="bi bi-people-fill"></i> Tim Kami</span>
            <h2 class="section-title mt-3" style="font-size:clamp(1.8rem,3.2vw,2.5rem);">Terapis yang mendampingi Anda</h2>
        </div>

        <div class="row g-4 justify-content-center">
            @forelse ($terapis as $t)
                @php($inisial = \Illuminate\Support\Str::of($t->user->nama_lengkap)->explode(' ')->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode(''))
                <div class="col-6 col-md-3" data-aos="fade-up" data-aos-delay="{{ ($loop->index % 4) * 80 }}">
                    <div class="vol-card">
                        <div class="vol-img">
                            @if ($t->foto_profil)
                                <img src="{{ asset('storage/'.$t->foto_profil) }}" alt="{{ $t->user->nama_lengkap }}" loading="lazy" style="width:100%;aspect-ratio:4/4.8;object-fit:cover;">
                            @else
                                <div class="d-flex align-items-center justify-content-center" style="width:100%;aspect-ratio:4/4.8;background:var(--clr-primary-light);">
                                    <span class="font-display fw-bold" style="font-size:3.2rem;color:var(--clr-primary);">{{ $inisial }}</span>
                                </div>
                            @endif
                        </div>
                        <div class="vol-overlay">
                            <div class="fw-bold font-display">{{ $t->user->nama_lengkap }}</div>
                            <div class="small opacity-75">{{ $t->spesialisasi ?: 'Terapis' }}</div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-muted">Informasi terapis segera hadir.</div>
            @endforelse
        </div>
    </div>
</section>

{{-- ============================ CTA ============================ --}}
<section class="section-pad pt-0" id="cta">
    <div class="container">
        <div class="cta-banner" data-aos="zoom-in">
            <i class="bi bi-heart-fill" style="font-size:2.4rem;"></i>
            <h2 class="mt-3">Mulai langkah pemulihan Anda hari ini.</h2>
            <p class="mb-4" style="opacity:.92;">Buat akun gratis, pilih paket, dan biarkan sistem mengatur sisanya.</p>
            <a href="{{ route('register') }}" class="btn-cta text-decoration-none d-inline-block"><i class="bi bi-person-plus me-2"></i>Daftar Sekarang</a>
        </div>
    </div>
</section>

@endsection

@push('styles')
<style>
    /* ---------- Slideshow hero ---------- */
    .hero-media { max-width: 580px; margin-left: auto; margin-right: auto; }
    .hero-slider { aspect-ratio: auto; overflow: hidden; background: #fff; padding: 12px;
        box-shadow: 0 30px 60px -25px rgba(22, 101, 52, .45); }
    .hero-slide-stage { position: relative; aspect-ratio: 16 / 11; border-radius: 22px; overflow: hidden; background: var(--clr-primary-light); }
    .hero-slide { position: absolute; inset: 0; margin: 0; opacity: 0; transition: opacity 1.2s ease; }
    .hero-slide.is-active { opacity: 1; z-index: 1; }
    .hero-slide img { width: 100%; height: 100%; object-fit: cover; transform: scale(1.08); }
    .hero-slide.is-active img { animation: heroZoom 7s ease-out forwards; }
    @keyframes heroZoom { from { transform: scale(1.08); } to { transform: scale(1); } }
    .hero-slide-chip { position: absolute; top: 14px; right: 14px; z-index: 3;
        display: inline-flex; align-items: center; gap: .4rem; padding: .4rem .85rem; border-radius: 999px;
        background: rgba(255,255,255,.92); backdrop-filter: blur(8px); font-weight: 600; font-size: .82rem; color: var(--clr-primary-dark);
        box-shadow: 0 8px 20px rgba(0,0,0,.12); transition: opacity .4s ease; }
    .hero-slide-chip.is-changing { opacity: 0; }
    .hero-slide-caption { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;
        padding: 1rem .9rem .4rem; }
    .hero-slide-sub { color: var(--clr-text-muted); font-size: .92rem; }
    .hero-slide-dots { display: flex; gap: .4rem; }
    .hero-slide-dots button { width: 9px; height: 9px; padding: 0; border: 0; border-radius: 999px; background: #CBD5E1; transition: all .35s ease; cursor: pointer; }
    .hero-slide-dots button.is-active { width: 28px; background: var(--clr-primary); }
    .hero-media .float-card { z-index: 5; }
    .hero-media .float-card-1 { top: -22px; left: -40px; }
    .hero-media .float-card-2 { bottom: 70px; right: -36px; }
    @media (max-width: 991px) { .hero-media .float-card-1 { left: -8px; } .hero-media .float-card-2 { right: -8px; } }
    @media (max-width: 575px) { .hero-media .float-card { display: none; } }
    @media (prefers-reduced-motion: reduce) {
        .hero-slide, .hero-slide-chip { transition: none; }
        .hero-slide.is-active img { animation: none; transform: none; }
    }
</style>
@endpush

@push('scripts')
<script>
(function () {
    var root = document.getElementById('hero-slider');
    if (!root) return;
    var slides = root.querySelectorAll('.hero-slide');
    var dots = root.querySelectorAll('.hero-slide-dots button');
    var chip = document.querySelector('.hero-slide-chip');
    var label = document.getElementById('hero-slide-label');
    if (slides.length < 2) return;

    var aktif = 0, timer = null, JEDA = 4500;

    function tampil(n) {
        slides[aktif].classList.remove('is-active');
        if (dots[aktif]) dots[aktif].classList.remove('is-active');
        aktif = (n + slides.length) % slides.length;
        slides[aktif].classList.add('is-active');
        if (dots[aktif]) dots[aktif].classList.add('is-active');
        chip.classList.add('is-changing');
        setTimeout(function () { label.textContent = slides[aktif].dataset.label; chip.classList.remove('is-changing'); }, 400);
    }
    function mulai() { berhenti(); timer = setInterval(function () { tampil(aktif + 1); }, JEDA); }
    function berhenti() { if (timer) clearInterval(timer); timer = null; }

    dots.forEach(function (d) {
        d.addEventListener('click', function () { tampil(parseInt(d.dataset.slide, 10)); mulai(); });
    });
    root.addEventListener('mouseenter', berhenti);
    root.addEventListener('mouseleave', mulai);
    document.addEventListener('visibilitychange', function () { document.hidden ? berhenti() : mulai(); });
    mulai();
})();
</script>
@endpush

{{-- Layout template HOPEWELL: dipakai oleh role PASIEN --}}
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.hopewell.head')
</head>
<body>

    <div id="preloader" aria-hidden="true">
        <div class="preload-ring"><i class="bi bi-heart-fill preload-heart"></i></div>
        <div class="preload-text">MEMUAT&hellip;</div>
    </div>

    @include('partials.hopewell.navbar')

    <main class="@yield('main_class', 'pt-5 mt-4')">
        <div class="@yield('alerts_class', 'container pt-4')">
            @include('partials.hopewell.alerts')
        </div>

        @yield('content')
    </main>

    @include('partials.hopewell.footer')

    @php($wa = config('services.whatsapp'))
    <a href="https://wa.me/{{ preg_replace('/\D/', '', $wa['nomor']) }}?text={{ rawurlencode($wa['pesan']) }}"
       class="wa-float" target="_blank" rel="noopener" aria-label="Chat WhatsApp Life Balance">
        <i class="bi bi-whatsapp"></i>
        <span class="wa-float-label">Chat via WhatsApp</span>
    </a>

    <div id="scrollTop" role="button" aria-label="Kembali ke atas" tabindex="0">
        <svg viewBox="0 0 52 52"><circle cx="26" cy="26" r="23"></circle><circle class="progress" cx="26" cy="26" r="23"></circle></svg>
        <i class="bi bi-arrow-up"></i>
    </div>

    @include('partials.hopewell.scripts')
</body>
</html>

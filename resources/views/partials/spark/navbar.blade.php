<header class="navbar-custom">
    <div class="navbar-left">
        <button class="btn-desktop-toggle d-none d-xl-flex align-items-center justify-content-center me-3"
            id="desktop-sidebar-toggle" aria-label="Kecilkan Sidebar">
            <i class="bi bi-chevron-bar-left"></i>
        </button>
        <button class="sidebar-toggle-btn me-2" id="sidebar-toggle" aria-label="Buka Menu">
            <i class="bi bi-list"></i>
        </button>
    </div>

    <div class="navbar-actions ms-auto">
        <button class="navbar-action-btn me-1" aria-label="Layar Penuh" id="btn-fullscreen">
            <i class="bi bi-arrows-fullscreen"></i>
        </button>

        <div class="dropdown ms-2">
            <button class="navbar-profile-btn dropdown-toggle" type="button" data-bs-toggle="dropdown"
                aria-expanded="false" id="profile-dropdown">
                <img src="{{ $avatarUrl }}" alt="Foto Profil" class="navbar-profile-img"
                    onerror="this.src='{{ asset('spark/assets/images/avatar.png') }}'">
                <span class="navbar-profile-name d-none d-md-inline">{{ $authUser->nama_lengkap }}</span>
                <i class="bi bi-chevron-down navbar-profile-caret"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-profile" aria-labelledby="profile-dropdown">
                <li class="dropdown-header">{{ ucfirst($authUser->role) }}</li>
                @if (session('last_login'))
                    <li>
                        <span class="dropdown-item-text small text-muted">
                            <i class="bi bi-clock-history"></i>
                            Login terakhir: {{ \Illuminate\Support\Carbon::parse(session('last_login'))->translatedFormat('d M Y, H:i') }}
                        </span>
                    </li>
                @endif
                @if ($authUser->isTerapis())
                    <li><a class="dropdown-item" href="{{ route('terapis.profil.edit') }}"><i class="bi bi-person"></i> Profil Saya</a></li>
                    <li><hr class="dropdown-divider"></li>
                @endif
                <li>
                    <form action="{{ route('auth.logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="bi bi-box-arrow-right"></i> Keluar
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>

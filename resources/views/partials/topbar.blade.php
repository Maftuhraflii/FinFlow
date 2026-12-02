<header class="ff-topbar no-print">
    <div class="d-flex align-items-center gap-3">
        <button id="ffSidebarOpen" type="button" class="btn btn-outline-secondary btn-sm d-lg-none" aria-label="Buka Menu">
            <i data-lucide="menu" style="width:18px;height:18px;"></i>
        </button>
        <div>
            <h1 class="h5 fw-bold mb-0">@yield('page_title', 'Dashboard')</h1>
            @hasSection('page_subtitle')
                <div class="text-secondary small d-none d-sm-block">@yield('page_subtitle')</div>
            @endif
        </div>
    </div>

    <div class="d-flex align-items-center gap-2">
        @yield('topbar_actions')

        <button type="button"
                class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center"
                style="width:36px;height:36px;"
                data-action="toggle-theme"
                title="Ganti Tema Terang / Gelap"
                aria-label="Ganti Tema">
            <i data-lucide="sun" data-theme-icon="dark" class="d-none" style="width:17px;height:17px;"></i>
            <i data-lucide="moon" data-theme-icon="light" style="width:17px;height:17px;"></i>
        </button>

        <div class="dropdown">
            <button class="btn btn-link text-decoration-none p-0 d-flex align-items-center gap-2 text-body" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                @if (auth()->user()->avatar_url)
                    <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="ff-avatar">
                @else
                    <span class="ff-avatar">{{ auth()->user()->initials }}</span>
                @endif
                <span class="d-none d-md-inline fw-semibold small">{{ auth()->user()->name }}</span>
                <i data-lucide="chevron-down" class="text-secondary" style="width:15px;height:15px;"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                <li class="px-3 py-2 border-bottom">
                    <div class="fw-semibold small">{{ auth()->user()->name }}</div>
                    <div class="text-secondary" style="font-size: 0.75rem;">{{ auth()->user()->email }}</div>
                </li>
                <li>
                    <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ route('settings.index') }}">
                        <i data-lucide="user-cog" style="width:16px;height:16px;"></i>
                        Profil & Pengaturan
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}" data-no-loading>
                        @csrf
                        <button type="submit" class="dropdown-item text-danger d-flex align-items-center gap-2 py-2">
                            <i data-lucide="log-out" style="width:16px;height:16px;"></i>
                            Keluar
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>

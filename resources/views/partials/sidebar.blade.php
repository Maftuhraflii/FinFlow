<aside id="ffSidebar" class="ff-sidebar no-print" aria-label="Navigasi Utama">
    <a href="{{ route('dashboard') }}" class="ff-sidebar-brand">
        <span class="ff-brand-mark">
            <i data-lucide="wallet-cards" style="width:20px;height:20px;"></i>
        </span>
        <div>
            <div class="fw-bold lh-sm fs-6">FinFlow</div>
            <div style="font-size: 0.7rem; color: rgba(203,213,225,0.72);">Personal Finance</div>
        </div>
        <button id="ffSidebarClose" type="button" class="btn btn-sm text-white-50 ms-auto d-lg-none" aria-label="Tutup Menu">
            <i data-lucide="x" style="width:18px;height:18px;"></i>
        </button>
    </a>

    <nav class="ff-sidebar-nav">
        <div class="ff-nav-section">Ringkasan</div>
        <a href="{{ route('dashboard') }}" class="ff-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i data-lucide="layout-dashboard"></i>
            <span>Dashboard</span>
        </a>

        <div class="ff-nav-section">Arus Kas</div>
        <a href="{{ route('transactions.index') }}" class="ff-nav-link {{ request()->routeIs('transactions.index') || request()->routeIs('transactions.show') ? 'active' : '' }}">
            <i data-lucide="arrow-left-right"></i>
            <span>Transaksi</span>
        </a>
        <a href="{{ route('transactions.income') }}" class="ff-nav-link {{ request()->routeIs('transactions.income') ? 'active' : '' }}">
            <i data-lucide="arrow-down-left"></i>
            <span>Pemasukan</span>
        </a>
        <a href="{{ route('transactions.expense') }}" class="ff-nav-link {{ request()->routeIs('transactions.expense') ? 'active' : '' }}">
            <i data-lucide="arrow-up-right"></i>
            <span>Pengeluaran</span>
        </a>

        <div class="ff-nav-section">Pengelolaan</div>
        <a href="{{ route('accounts.index') }}" class="ff-nav-link {{ request()->routeIs('accounts.*') ? 'active' : '' }}">
            <i data-lucide="landmark"></i>
            <span>Rekening</span>
        </a>
        <a href="{{ route('categories.index') }}" class="ff-nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
            <i data-lucide="tags"></i>
            <span>Kategori</span>
        </a>
        <a href="{{ route('budgets.index') }}" class="ff-nav-link {{ request()->routeIs('budgets.*') ? 'active' : '' }}">
            <i data-lucide="pie-chart"></i>
            <span>Anggaran</span>
        </a>
        <a href="{{ route('savings.index') }}" class="ff-nav-link {{ request()->routeIs('savings.*') ? 'active' : '' }}">
            <i data-lucide="piggy-bank"></i>
            <span>Tabungan</span>
        </a>

        <div class="ff-nav-section">Analitik & Sistem</div>
        <a href="{{ route('reports.index') }}" class="ff-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
            <i data-lucide="file-bar-chart"></i>
            <span>Laporan</span>
        </a>
        <a href="{{ route('settings.index') }}" class="ff-nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
            <i data-lucide="settings"></i>
            <span>Pengaturan</span>
        </a>
    </nav>

    <div class="ff-sidebar-footer">
        <div class="d-flex align-items-center gap-2">
            @if (auth()->user()->avatar_url)
                <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="ff-avatar">
            @else
                <span class="ff-avatar">{{ auth()->user()->initials }}</span>
            @endif
            <div class="min-w-0 flex-grow-1">
                <div class="fw-semibold text-white text-truncate small">{{ auth()->user()->name }}</div>
                <div class="text-truncate" style="font-size: 0.72rem; color: rgba(203,213,225,0.68);">{{ auth()->user()->email }}</div>
            </div>
        </div>
    </div>
</aside>

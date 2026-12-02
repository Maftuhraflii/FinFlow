<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light dark">
    <script>
        (function () {
            var stored = null;
            try { stored = localStorage.getItem('color-scheme'); } catch (e) {}
            if (!stored) {
                var serverPref = @json(auth()->user()?->theme_preference ?? 'system');
                if (serverPref === 'light' || serverPref === 'dark') {
                    stored = serverPref;
                    try { localStorage.setItem('color-scheme', stored); } catch (e) {}
                }
            }
            var meta = document.querySelector('meta[name="color-scheme"]');
            if (meta && stored) meta.content = stored;
            var resolved = stored || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-bs-theme', resolved);
        })();
    </script>
    <title>@yield('title', 'Dashboard') — FinFlow Personal Finance</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/finflow.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    <div class="ff-shell">
        @include('partials.sidebar')
        <div id="ffSidebarBackdrop" class="ff-sidebar-backdrop"></div>

        <div class="ff-main">
            @include('partials.topbar')

            <main class="ff-content">
                @if ($errors->any())
                    <div class="alert alert-danger border-0 shadow-sm alert-dismissible fade show mb-4 no-print" role="alert">
                        <div class="d-flex align-items-start gap-2">
                            <i data-lucide="alert-circle" class="flex-shrink-0 mt-1" style="width:18px;height:18px;"></i>
                            <div>
                                <div class="fw-semibold mb-1">Terjadi kesalahan validasi:</div>
                                <ul class="mb-0 ps-3 small">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    {{-- Toast Notifications --}}
    <div id="ffToastContainer" class="toast-container position-fixed bottom-0 end-0 p-3 no-print" style="z-index: 1090;">
        @if (session('success'))
            <div class="toast ff-auto-toast align-items-center text-bg-success border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body d-flex align-items-center gap-2 fw-medium">
                        <i data-lucide="check-circle-2" style="width:18px;height:18px;"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="toast ff-auto-toast align-items-center text-bg-danger border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body d-flex align-items-center gap-2 fw-medium">
                        <i data-lucide="alert-triangle" style="width:18px;height:18px;"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
                </div>
            </div>
        @endif
    </div>

    {{-- Confirmation Delete Modal --}}
    <div class="modal fade" id="ffConfirmDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h6 class="modal-title fw-bold d-flex align-items-center gap-2 text-danger">
                        <i data-lucide="trash-2" style="width:18px;height:18px;"></i>
                        Konfirmasi Hapus
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body small text-secondary" id="ffConfirmDeleteMessage">
                    Apakah Anda yakin ingin menghapus data ini?
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <form id="ffConfirmDeleteForm" method="POST" action="#">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm px-3">Ya, Hapus</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @stack('modals')

    <script>
        window.FINFLOW_ROUTES = {
            themePreference: @json(route('settings.preferences.update')),
        };
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="{{ asset('js/finflow.js') }}"></script>
    @stack('scripts')
</body>
</html>

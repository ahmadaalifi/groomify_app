<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ?? 'GROOMIFY' }}</title>
        <meta name="description" content="GROOMIFY barbershop reservation interface.">
        <link rel="icon" type="image/jpeg" href="{{ asset('images/groomify-logo.jpeg') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/groomify-logo.jpeg') }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <style>{!! file_get_contents(resource_path('css/themes/steadiness.css')) !!}</style>
        <style>{!! file_get_contents(resource_path('css/themes/disc-switcher.css')) !!}</style>
    </head>
    <body>
        @include('themes.shared.disc-switcher')
        @php
            $navLinks = [
                ['label' => 'Beranda', 'route' => 'home', 'key' => 'beranda', 'active' => request()->routeIs('home')],
                ['label' => 'Layanan', 'href' => route('home').'#layanan', 'key' => 'layanan', 'active' => false],
                ['label' => 'Capster', 'href' => route('home').'#capster', 'key' => 'capster', 'active' => false],
            ];

            if (auth()->check()) {
                $navLinks[] = [
                    'label' => 'Riwayat',
                    'href' => route('history.index'),
                    'key' => 'reservasi',
                    'active' => request()->routeIs('history.index', 'dashboard', 'reservations.*', 'booking.schedule', 'booking.payment'),
                ];
            }
        @endphp

        <div class="site-shell">
            <header class="topbar">
                <div class="container topbar-inner">
                    <a class="brandmark" href="{{ route('home') }}">
                        <img class="brandmark-image" src="{{ asset('images/groomify-logo.jpeg') }}" alt="Groomify">
                        <span class="brandmark-text">Groomify</span>
                    </a>

                    <button class="menu-toggle-btn" aria-label="Buka Menu" aria-expanded="false" data-menu-toggle>
                        <span class="bar"></span>
                        <span class="bar"></span>
                        <span class="bar"></span>
                    </button>

                    <div class="main-nav" aria-label="Navigasi utama">
                        <nav class="desktop-nav">
                            @foreach ($navLinks as $link)
                                <a href="{{ $link['href'] ?? route($link['route']) }}" data-nav-key="{{ $link['key'] }}" @class(['nav-link', 'is-active' => $link['active'] ?? request()->routeIs($link['route'])])>{{ $link['label'] }}</a>
                            @endforeach
                        </nav>
                        <div class="nav-actions">
                            @auth
                                <form method="POST" action="{{ route('logout') }}" onsubmit="return confirm('Apakah Anda yakin ingin keluar?')">
                                    @csrf
                                    <input type="hidden" name="redirect" value="{{ request()->getRequestUri() }}">
                                    <button class="nav-logout-link" type="submit">Keluar</button>
                                </form>
                                <div class="nav-user-chip" title="{{ auth()->user()->name }}">
                                    <strong>{{ auth()->user()->name }}</strong>
                                </div>
                            @else
                                <a class="nav-login" href="{{ route('login') }}">Masuk</a>
                                <a class="btn btn-dark btn-nav" href="{{ route('register') }}">Daftar</a>
                            @endauth
                        </div>
                    </div>
                </div>
            </header>

            <div class="menu-overlay" data-menu-overlay></div>

            <main class="page-body">
                @if ((session('error') || session('status')) && ! request()->routeIs('login'))
                    @php
                        $statusMessage = (string) session('status', '');
                        $normalizedStatusMessage = \Illuminate\Support\Str::lower($statusMessage);
                        $isError = session()->has('error') || \Illuminate\Support\Str::contains($normalizedStatusMessage, ['batal', 'gagal', 'belum berhasil', 'habis', 'tidak bisa', 'tidak diproses']);
                        $isInfo = !session()->has('error') && \Illuminate\Support\Str::contains($normalizedStatusMessage, ['diproses', 'konfirmasi', 'tunggu']);
                        $isLoginPrompt = !session()->has('error') && \Illuminate\Support\Str::contains($normalizedStatusMessage, ['masuk dulu', 'login dulu']);
                        $modalMessage = session('error') ?? session('status');
                        $modalTitle = session()->has('error')
                            ? 'Perhatian'
                            : ($isError
                                ? 'Pemesanan Dibatalkan'
                                : ($isLoginPrompt
                                    ? 'Login Diperlukan'
                                    : ($isInfo ? 'Informasi Pembayaran' : 'Berhasil')));
                    @endphp
                    <div class="success-modal-overlay" id="globalSuccessModal">
                        <div class="success-modal-card">
                            <div class="success-modal-icon" style="{{ $isError ? 'background: rgba(213, 59, 47, 0.12); color: #d53b2f; border-color: rgba(213, 59, 47, 0.24);' : (($isInfo || $isLoginPrompt) ? 'background: rgba(216, 175, 53, 0.14); color: #8d7122; border-color: rgba(216, 175, 53, 0.24);' : '') }}">
                                @if ($isError)
                                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                @elseif ($isInfo || $isLoginPrompt)
                                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                                @else
                                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M8 12l3 3 5-5"/></svg>
                                @endif
                            </div>
                            <h2 class="success-modal-title">{{ $modalTitle }}</h2>
                            <p class="success-modal-desc">{{ $modalMessage }}</p>
                            <button class="success-modal-btn" id="globalModalClose">Tutup</button>
                        </div>
                    </div>
                    <script>
                        (() => {
                            const overlay = document.getElementById('globalSuccessModal');
                            const closeBtn = document.getElementById('globalModalClose');
                            if (!overlay) return;

                            const dismiss = () => {
                                overlay.classList.add('is-leaving');
                                setTimeout(() => overlay.remove(), 350);
                            };

                            const timer = setTimeout(dismiss, 4500);

                            overlay.addEventListener('click', () => { clearTimeout(timer); dismiss(); });
                            closeBtn?.addEventListener('click', (e) => { e.stopPropagation(); clearTimeout(timer); dismiss(); });
                        })();
                    </script>
                @endif

                @yield('content')
            </main>

            <footer class="site-footer">
                <div class="container footer-grid">
                    <div class="footer-brand-block">
                        <div class="footer-brand">Groomify</div>
                        <p class="footer-copy">© 2026 Groomify Barbershop. All rights reserved.</p>
                    </div>
                    <div class="footer-links">
                        <a href="https://api.whatsapp.com/send?phone=6281803974879&text=Halo,%20Groomify%20Barbershop!%20Saya%20mau%20tanya-tanya/order" target="_blank" rel="noreferrer">Kontak</a>
                        <a href="https://www.instagram.com/groomify.id?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==" target="_blank" rel="noreferrer">Instagram</a>
                        <a href="https://maps.app.goo.gl/e95ykydWUzTsCQcH8" target="_blank" rel="noreferrer">Lokasi</a>
                    </div>
                </div>
            </footer>
        </div>
        <script>{!! file_get_contents(resource_path('js/themes/steadiness.js')) !!}</script>
    </body>
</html>

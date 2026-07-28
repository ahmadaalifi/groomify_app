<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ?? 'GROOMIFY' }}</title>
        <meta name="description" content="GROOMIFY barbershop reservation interface.">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
                [
                    'label' => 'Riwayat',
                    'href' => auth()->check() ? route('history.index') : route('login'),
                    'key' => 'reservasi',
                    'active' => request()->routeIs('history.index', 'dashboard', 'profile.show', 'reservations.*', 'booking.schedule', 'booking.payment'),
                ],
            ];
        @endphp

        <div class="site-shell">
            <header class="topbar">
                <div class="container topbar-inner">
                    <a class="brandmark" href="{{ route('home') }}">
                        <img class="brandmark-image" src="{{ asset('images/groomify-logo.jpeg') }}" alt="Groomify">
                        <span class="brandmark-text">Groomify</span>
                    </a>

                    <nav class="desktop-nav">
                        @foreach ($navLinks as $link)
                            <a href="{{ $link['href'] ?? route($link['route']) }}" data-nav-key="{{ $link['key'] }}" @class(['nav-link', 'is-active' => $link['active'] ?? request()->routeIs($link['route'])])>{{ $link['label'] }}</a>
                        @endforeach
                    </nav>
                    <div class="nav-actions">
                        @auth
                            <a class="btn btn-outline btn-nav" href="{{ route('profile.show') }}">Profil</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="btn btn-outline btn-nav" type="submit">Keluar</button>
                            </form>
                        @else
                            <a class="nav-login" href="{{ route('login') }}">Masuk</a>
                            <a class="btn btn-dark btn-nav" href="{{ route('register') }}">Daftar</a>
                        @endauth
                    </div>
                </div>
            </header>

            <main class="page-body">
                @if (session('error') || session('status'))
                    @php
                        $isError = session()->has('error') || \Illuminate\Support\Str::contains(session('status'), ['batal', 'gagal', 'belum berhasil', 'habis', 'tidak bisa', 'tidak diproses']);
                        $isInfo = !session()->has('error') && \Illuminate\Support\Str::contains(session('status'), ['diproses', 'konfirmasi', 'tunggu']);
                        $modalMessage = session('error') ?? session('status');
                        $modalTitle = session()->has('error') ? 'Perhatian' : ($isError ? 'Pemesanan Dibatalkan' : ($isInfo ? 'Informasi Pembayaran' : 'Berhasil'));
                    @endphp
                    <div class="success-modal-overlay" id="globalSuccessModal">
                        <div class="success-modal-card">
                            <div class="success-modal-icon" style="{{ $isError ? 'background: rgba(213, 59, 47, 0.12); color: #d53b2f; border-color: rgba(213, 59, 47, 0.24);' : ($isInfo ? 'background: rgba(216, 175, 53, 0.14); color: #8d7122; border-color: rgba(216, 175, 53, 0.24);' : '') }}">
                                @if ($isError)
                                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                @elseif ($isInfo)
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
                        <p class="footer-copy">{{ $footerTagline ?? 'Elevating the standard of male grooming with precision and luxury.' }}</p>
                    </div>
                    <div class="footer-column">
                        <span class="footer-label">Tautan Cepat</span>
                        <a href="{{ route('home') }}">Tentang Kami</a>
                        <a href="{{ route('home') }}#layanan">Layanan</a>
                        <a href="{{ route('home') }}#capster">Capster</a>
                        <a href="{{ auth()->check() ? route('history.index') : route('login') }}">Reservasi</a>
                    </div>
                    <div class="footer-column">
                        <span class="footer-label">Kontak Kami</span>
                        <p>Jl. Komp. Permata Buah Batu Ruko 1 No.1,<br>Lengkong, Kec. Bojongsoang,<br>Kabupaten Bandung, Jawa Barat 40287</p>
                        <p>0818-0397-4879</p>
                    </div>
                    <div class="footer-column footer-copy-right">
                        <span class="footer-label">Legalitas</span>
                        <a href="#">Kebijakan Privasi</a>
                        <a href="#">Syarat & Ketentuan</a>
                        <p>© 2026 Groomify. Modern Executive Grooming.</p>
                    </div>
                </div>
            </footer>
        </div>
        <script>{!! file_get_contents(resource_path('js/themes/steadiness.js')) !!}</script>
    </body>
</html>

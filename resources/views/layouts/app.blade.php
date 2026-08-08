<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-disc-theme="{{ session('disc_theme', 'steadiness') }}">
    <head>
        @php
            $host = request()->getHost();
            $hasViteBuild = file_exists(public_path('build/manifest.json'));
            $hasViteHot = file_exists(public_path('hot'));
            $isTunnelRequest = str_contains($host, 'ngrok');
            $useInlineAssets = $isTunnelRequest || (! $hasViteBuild && ! $hasViteHot);
        @endphp

        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ?? 'GROOMIFY' }}</title>
        <meta name="description" content="GROOMIFY barbershop reservation interface.">
        <link rel="icon" type="image/jpeg" href="{{ asset('images/groomify-logo.jpeg') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/groomify-logo.jpeg') }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
        @if (! $useInlineAssets && ($hasViteBuild || $hasViteHot))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <style>{!! file_get_contents(resource_path('css/app.css')) !!}</style>
        @endif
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
                    'active' => request()->routeIs('history.index', 'reservations.*', 'booking.services', 'booking.capsters', 'booking.schedule', 'booking.payment', 'booking.payment.*'),
                ],
            ];
        @endphp
        <div class="site-shell">
            <header class="topbar">
                <div class="container topbar-inner">
                    <a class="brandmark" href="{{ route('home') }}">
                        <img class="brandmark-image" src="{{ asset('images/groomify-logo.jpeg') }}" alt="Groomify">
                        <div class="brandmark-copy">
                            <strong>Groomify</strong>
                        </div>
                    </a>

                    <nav class="desktop-nav">
                        @foreach ($navLinks as $link)
                            <a href="{{ $link['href'] ?? route($link['route']) }}" data-nav-key="{{ $link['key'] }}" @class(['nav-link', 'nav-link-reserve' => $link['key'] === 'reservasi', 'is-active' => $link['active'] ?? request()->routeIs($link['route'])])>{{ $link['label'] }}</a>
                        @endforeach
                    </nav>
                    <div class="nav-actions">
                        @auth
                            <a class="btn btn-outline btn-nav" href="{{ route('profile.show') }}">Profil</a>
                            <form method="POST" action="{{ route('logout') }}" data-confirm-logout>
                                @csrf
                                <input type="hidden" name="redirect" value="{{ request()->getRequestUri() }}">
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
                @if (session('status') && ! session('payment_popup') && ! session('reset_password_popup') && ! request()->routeIs('login'))
                    <div class="container flash-wrap">
                        <div class="flash-message">{{ session('status') }}</div>
                    </div>
                @endif

                @yield('content')
            </main>

            @if (session('payment_popup'))
                <div class="flash-modal-overlay" data-flash-modal>
                    <div class="flash-modal">
                        <div class="flash-modal-icon">✓</div>
                        <span class="eyebrow">Pembayaran Berhasil</span>
                        <h2>Pembayaran Anda sudah diterima.</h2>
                        <p>{{ session('status') }}</p>
                        <button class="btn btn-gold wide-btn" type="button" data-dismiss-modal>Tutup</button>
                    </div>
                </div>
            @endif

            @if (session('reset_password_popup'))
                <div class="flash-modal-overlay" data-flash-modal>
                    <div class="flash-modal flash-modal-mail">
                        <div class="flash-modal-icon">✉</div>
                        <span class="eyebrow">Email Reset Terkirim</span>
                        <h2>Cek inbox Anda sekarang.</h2>
                        <p>Link untuk membuat password baru sudah dikirim ke <strong>{{ session('reset_password_popup.email') }}</strong>.</p>
                        <p>Jika belum muncul, cek folder spam atau coba kirim ulang beberapa saat lagi.</p>
                        <button class="btn btn-gold wide-btn" type="button" data-dismiss-modal>Tutup</button>
                    </div>
                </div>
            @endif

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

        @if ($useInlineAssets)
            <script>{!! file_get_contents(resource_path('js/app.js')) !!}</script>
        @endif
    </body>
</html>

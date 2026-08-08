<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ?? 'Groomify Barbershop' }}</title>
        <meta name="description" content="Groomify Barbershop reservation interface.">
        <link rel="icon" type="image/jpeg" href="{{ asset('images/groomify-logo.jpeg') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/groomify-logo.jpeg') }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
        <style>{!! file_get_contents(resource_path('css/themes/dominance.css')) !!}</style>
        <style>{!! file_get_contents(resource_path('css/themes/disc-switcher.css')) !!}</style>
    </head>
    <body @class(['auth-body' => $hideChrome ?? false])>
        @include('themes.shared.disc-switcher')
        @php
            $hideChrome = $hideChrome ?? false;
            $navLinks = [
                ['label' => 'Beranda', 'href' => route('home'), 'active' => request()->routeIs('home', 'dashboard')],
                ['label' => 'Reservasi', 'href' => route('booking.services'), 'active' => request()->routeIs('booking.*')],
                ['label' => 'Riwayat', 'href' => auth()->check() ? route('history.index') : route('login'), 'active' => request()->routeIs('history.index', 'reservations.*')],
            ];
        @endphp

        @unless ($hideChrome)
            <header class="site-header">
                <div class="site-container header-inner">
                    <a class="brand" href="{{ route('home') }}" aria-label="Groomify Barbershop">
                        <img src="{{ asset('images/groomify-logo.jpeg') }}" alt="">
                        <span>Groomify Barbershop</span>
                    </a>

                    <button class="menu-toggle-btn" aria-label="Buka Menu" aria-expanded="false" data-menu-toggle>
                        <span class="bar"></span>
                        <span class="bar"></span>
                        <span class="bar"></span>
                    </button>

                    <nav class="main-nav" aria-label="Navigasi utama">
                        @foreach ($navLinks as $link)
                            <a @class(['nav-item', 'is-active' => $link['active']]) href="{{ $link['href'] }}">{{ $link['label'] }}</a>
                        @endforeach

                        @auth
                            <form method="POST" action="{{ route('logout') }}" onsubmit="return confirm('Apakah Anda yakin ingin keluar dari Groomify?');">
                                @csrf
                                <input type="hidden" name="redirect" value="{{ request()->getRequestUri() }}">
                                <button class="nav-item nav-button" type="submit">Logout</button>
                            </form>
                            <span class="customer-pill">{{ auth()->user()->name ?: 'Customer A' }}</span>
                        @else
                            <a class="customer-pill" href="{{ route('login') }}">Masuk / Daftar</a>
                        @endauth
                    </nav>
                </div>
            </header>
        @endunless

        <div class="menu-overlay" data-menu-overlay></div>

        <div class="toast-container">
            @if (session('status'))
                <div class="toast-message toast-message--success" role="status" aria-live="polite">
                    <span class="toast-icon">✓</span>
                    <span>{{ session('status') }}</span>
                    <button type="button" class="toast-close" aria-label="Close">&times;</button>
                </div>
            @endif
            @if (session('error'))
                <div class="toast-message toast-message--error" role="alert" aria-live="assertive">
                    <span class="toast-icon">✕</span>
                    <span>{{ session('error') }}</span>
                    <button type="button" class="toast-close" aria-label="Close">&times;</button>
                </div>
            @endif
        </div>

        <main class="page-main">
            @yield('content')
        </main>

        @unless ($hideChrome)
            <footer class="site-footer">
                <div class="site-container footer-inner">
                    <div class="footer-brand-block">
                        <a class="brand footer-brand" href="{{ route('home') }}">
                            <img src="{{ asset('images/groomify-logo.jpeg') }}" alt="">
                            <span>Groomify Barbershop</span>
                        </a>
                        <p class="footer-tagline">Reservasi grooming premium di Permata Buah Batu.</p>
                    </div>

                    <div class="footer-social-panel">
                        <a class="footer-instagram" href="https://www.instagram.com/groomify.id/" target="_blank" rel="noopener noreferrer" aria-label="Instagram Groomify">
                            <svg aria-hidden="true" viewBox="0 0 24 24" focusable="false">
                                <rect x="3" y="3" width="18" height="18" rx="5"></rect>
                                <circle cx="12" cy="12" r="4"></circle>
                                <circle cx="17.5" cy="6.5" r="1.2"></circle>
                            </svg>
                            <span>
                                <strong>@groomify.id</strong>
                                <small>Instagram Groomify</small>
                            </span>
                        </a>
                        <p class="footer-copy">© 2026 Groomify Barbershop Permata Buah Batu.</p>
                    </div>
                </div>
            </footer>
        @endunless
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const toasts = document.querySelectorAll('.toast-message');
                toasts.forEach(toast => {
                    // Auto close after 4 seconds
                    const timeout = setTimeout(() => {
                        dismissToast(toast);
                    }, 4000);

                    // Close button click
                    const closeBtn = toast.querySelector('.toast-close');
                    if (closeBtn) {
                        closeBtn.addEventListener('click', () => {
                            clearTimeout(timeout);
                            dismissToast(toast);
                        });
                    }
                });

                function dismissToast(toast) {
                    toast.classList.add('fade-out');
                    toast.addEventListener('animationend', function () {
                        toast.remove();
                    });
                }
            });
        </script>
        <script>{!! file_get_contents(resource_path('js/themes/dominance.js')) !!}</script>
    </body>
</html>

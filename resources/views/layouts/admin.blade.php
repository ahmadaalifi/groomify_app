<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @php
            $hasAppScript = file_exists(resource_path('js/app.js'));
        @endphp
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ?? 'Admin Groomify' }}</title>
        <meta name="description" content="Admin barbershop Groomify.">
        <link rel="icon" type="image/jpeg" href="{{ asset('images/groomify-logo.jpeg') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/groomify-logo.jpeg') }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <style>{!! file_get_contents(resource_path('css/app.css')) !!}</style>
    </head>
    <body class="admin-body">
        @php($adminUser = auth()->user())
        <div class="admin-shell">
            <aside class="admin-sidebar">
                <a class="admin-brand" href="{{ route('admin.dashboard') }}">
                    <img class="brandmark-image" src="{{ asset('images/groomify-logo.jpeg') }}" alt="Groomify">
                    <div>
                        <strong>Groomify Admin</strong>
                        <span>Barbershop Control</span>
                    </div>
                </a>

                <nav class="admin-nav">
                    <a @class(['admin-nav-link', 'is-active' => request()->routeIs('admin.dashboard')]) href="{{ route('admin.dashboard') }}">Dashboard</a>
                    <a @class(['admin-nav-link', 'is-active' => request()->routeIs('admin.reservations.*')]) href="{{ route('admin.reservations.index') }}">Reservasi</a>
                    <a @class(['admin-nav-link', 'is-active' => request()->routeIs('admin.services.*')]) href="{{ route('admin.services.index') }}">Layanan</a>
                    <a @class(['admin-nav-link', 'is-active' => request()->routeIs('admin.barbers.*')]) href="{{ route('admin.barbers.index') }}">Capster</a>
                    <a @class(['admin-nav-link', 'is-active' => request()->routeIs('admin.customers.*')]) href="{{ route('admin.customers.index') }}">Pelanggan</a>
                </nav>

                <div class="admin-sidebar-footer">
                    <span>Masuk sebagai</span>
                    <strong>{{ $adminUser?->name ?? 'Admin Groomify' }}</strong>
                    <form method="POST" action="{{ route('logout') }}" data-confirm-logout>
                        @csrf
                        <input type="hidden" name="redirect" value="{{ request()->getRequestUri() }}">
                        <button class="btn btn-outline wide-btn" type="submit">Keluar</button>
                    </form>
                </div>
            </aside>

            <div class="admin-menu-overlay" data-admin-menu-overlay></div>

            <main class="admin-main">
                <header class="admin-topbar">
                    <div class="admin-topbar-head">
                        <button class="admin-menu-toggle" type="button" aria-label="Buka Menu Admin" aria-expanded="false" data-admin-menu-toggle>
                            <span class="bar"></span>
                            <span class="bar"></span>
                            <span class="bar"></span>
                        </button>
                        <div>
                            <span class="eyebrow">Admin Barbershop</span>
                            <h1>{{ $heading ?? 'Admin Groomify' }}</h1>
                        </div>
                    </div>
                    <div class="admin-topbar-meta">
                        <span>Terhubung ke data Groomify</span>
                    </div>
                </header>

                @if (session('status'))
                    <div class="flash-wrap">
                        <div class="flash-message">{{ session('status') }}</div>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
        @if ($hasAppScript)
            <script>{!! file_get_contents(resource_path('js/app.js')) !!}</script>
        @endif
        <script>
            (() => {
                const toggleBtn = document.querySelector('[data-admin-menu-toggle]');
                const sidebar = document.querySelector('.admin-sidebar');
                const overlay = document.querySelector('[data-admin-menu-overlay]');

                if (!toggleBtn || !sidebar || !overlay) {
                    return;
                }

                const toggleMenu = (forceOpen = null) => {
                    const isOpen = forceOpen === null
                        ? !sidebar.classList.contains('is-open')
                        : forceOpen;

                    sidebar.classList.toggle('is-open', isOpen);
                    overlay.classList.toggle('is-active', isOpen);
                    toggleBtn.classList.toggle('is-active', isOpen);
                    toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                    document.body.style.overflow = isOpen ? 'hidden' : '';
                };

                toggleBtn.addEventListener('click', () => toggleMenu());
                overlay.addEventListener('click', () => toggleMenu(false));

                sidebar.querySelectorAll('a, button').forEach((node) => {
                    node.addEventListener('click', () => {
                        if (window.innerWidth <= 1080) {
                            toggleMenu(false);
                        }
                    });
                });

                window.addEventListener('resize', () => {
                    if (window.innerWidth > 1080) {
                        toggleMenu(false);
                    }
                });

                toggleMenu(false);
            })();
        </script>
    </body>
</html>

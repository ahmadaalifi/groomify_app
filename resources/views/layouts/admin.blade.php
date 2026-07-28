<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ?? 'Admin Groomify' }}</title>
        <meta name="description" content="Admin barbershop Groomify.">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <style>{!! file_get_contents(resource_path('css/app.css')) !!}</style>
        @endif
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
                </nav>

                <div class="admin-sidebar-footer">
                    <span>Masuk sebagai</span>
                    <strong>{{ $adminUser?->name ?? 'Admin Groomify' }}</strong>
                    <form method="POST" action="{{ route('logout') }}" data-confirm-logout>
                        @csrf
                        <button class="btn btn-outline wide-btn" type="submit">Keluar</button>
                    </form>
                </div>
            </aside>

            <main class="admin-main">
                <header class="admin-topbar">
                    <div>
                        <span class="eyebrow">Admin Barbershop</span>
                        <h1>{{ $heading ?? 'Admin Groomify' }}</h1>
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
    </body>
</html>

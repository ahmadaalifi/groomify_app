@extends('themes.dominance.layouts.app', ['title' => 'Login · Groomify Barbershop', 'hideChrome' => true])

@section('content')
    <section class="auth-page">
        <div class="auth-art" aria-hidden="true">
            <div class="auth-art-copy">
                <strong>Groomify Barbershop</strong>
                <span>Rasakan pengalaman cukur rambut premium dengan pelayanan profesional dan fasilitas terbaik.</span>
            </div>
        </div>

        <div class="auth-form-wrap">
            <div class="auth-form-card auth-form-card-login">
                <a class="auth-back" href="{{ route('home') }}">← Kembali ke Beranda</a>
                <img class="auth-logo" src="{{ asset('images/groomify-logo.jpeg') }}" alt="Groomify">

                <div class="auth-heading">
                    <h1>Masuk ke Akun Anda</h1>
                    <p>Kelola reservasi Groomify dengan cepat dan mudah.</p>
                </div>

                @if (session('status'))
                    <div class="auth-alert">{{ session('status') }}</div>
                @endif

                <form class="auth-form" method="POST" action="{{ route('login.store') }}">
                    @csrf
                    @if (!empty($adminIntent))
                        <input type="hidden" name="admin_intent" value="1">
                    @endif

                    <label class="field-group">
                        <span>Email Address</span>
                        <div class="field-control">
                            <span class="field-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                            </span>
                            <input type="text" name="login" value="{{ old('login') }}" placeholder="contoh@email.com" autocomplete="email">
                        </div>
                        @error('login')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>

                    <label class="field-group">
                        <span class="field-label-row">
                            <span>Password</span>
                            <a href="{{ route('password.request') }}">Lupa Password?</a>
                        </span>
                        <div class="field-control">
                            <span class="field-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </span>
                            <input type="password" name="password" placeholder="Minimal 8 karakter" autocomplete="current-password">
                            <button type="button" class="password-toggle" aria-label="Toggle password visibility">
                                <svg class="eye-open" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="eye-closed" style="display:none" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                        @error('password')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>

                    <button class="btn btn-gold auth-submit" type="submit">LOGIN</button>
                </form>

                <div class="auth-divider"></div>

                <p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar Sekarang</a></p>
            </div>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggleBtn = document.querySelector('.password-toggle');
            if (toggleBtn) {
                const passwordInput = toggleBtn.previousElementSibling;
                const eyeOpen = toggleBtn.querySelector('.eye-open');
                const eyeClosed = toggleBtn.querySelector('.eye-closed');
                
                toggleBtn.addEventListener('click', function () {
                    if (passwordInput.type === 'password') {
                        passwordInput.type = 'text';
                        eyeOpen.style.display = 'none';
                        eyeClosed.style.display = 'block';
                    } else {
                        passwordInput.type = 'password';
                        eyeOpen.style.display = 'block';
                        eyeClosed.style.display = 'none';
                    }
                });
            }
        });
    </script>
@endsection

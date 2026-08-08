@extends('themes.steadiness.layouts.app', ['title' => 'Masuk · GROOMIFY'])

@section('content')
    <div class="container auth-layout-page">
        <a class="back-link back-link-strong" href="{{ route('home') }}">← Kembali ke Beranda</a>
        <section class="auth-split-card">
            <div class="auth-visual-panel auth-visual-barber">
                <div class="auth-visual-copy">
                    <strong>Presisi dalam Setiap Detail.</strong>
                    <p>Bergabunglah dengan komunitas eksklusif kami untuk pengalaman grooming yang dipersonalisasi dan jadwal yang fleksibel.</p>
                </div>
            </div>
            <div class="auth-form-panel">
                <span class="eyebrow">Selamat Datang Kembali</span>
                <h1>Silakan masuk untuk melanjutkan.</h1>
                @if (session('status'))
                    <div class="auth-alert">{{ session('status') }}</div>
                @endif
                <form class="form-grid" method="POST" action="{{ route('login.store') }}">
                    @csrf
                    @if (!empty($adminIntent))
                        <input type="hidden" name="admin_intent" value="1">
                    @endif
                    <label>
                        <span>Email/No. HP</span>
                        <input type="text" name="login" value="{{ old('login') }}" placeholder="nama@email.com">
                        @error('login')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>
                    <label>
                        <div class="label-row">
                            <span>Kata Sandi</span>
                            <a href="{{ route('password.request') }}">Lupa Password?</a>
                        </div>
                        <input type="password" name="password" placeholder="••••••••">
                        @error('password')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>
                    <button class="btn btn-dark" type="submit">Masuk</button>
                </form>
                <p class="auth-alt center-text">Belum punya akun? <a href="{{ route('register') }}">Daftar Sekarang</a></p>
            </div>
        </section>
    </div>
@endsection

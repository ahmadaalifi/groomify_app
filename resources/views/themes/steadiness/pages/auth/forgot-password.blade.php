@extends('themes.steadiness.layouts.app', ['title' => 'Lupa Password · GROOMIFY'])

@section('content')
    <div class="container auth-layout-page">
        <a class="back-link back-link-strong" href="{{ route('login') }}">← Kembali ke Login</a>
        <section class="auth-split-card">
            <div class="auth-visual-panel auth-visual-barber">
                <div class="auth-visual-copy">
                    <strong>Akses akun Anda kembali.</strong>
                    <p>Masukkan email yang terdaftar dan kami akan kirimkan link untuk membuat kata sandi baru.</p>
                </div>
            </div>
            <div class="auth-form-panel">
                <span class="eyebrow">Lupa Password</span>
                <h1>Minta link reset password.</h1>
                <form class="form-grid" method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <label>
                        <span>Email</span>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="contoh@email.com">
                        @error('email')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>
                    <button class="btn btn-dark" type="submit">Kirim Link Reset</button>
                </form>
                <p class="auth-alt center-text">Sudah ingat password? <a href="{{ route('login') }}">Masuk Sekarang</a></p>
            </div>
        </section>
    </div>
@endsection

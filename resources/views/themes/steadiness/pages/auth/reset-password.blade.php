@extends('themes.steadiness.layouts.app', ['title' => 'Reset Password · GROOMIFY'])

@section('content')
    <div class="container auth-layout-page">
        <a class="back-link back-link-strong" href="{{ route('login') }}">← Kembali ke Login</a>
        <section class="auth-split-card">
            <div class="auth-visual-panel auth-visual-barber">
                <div class="auth-visual-copy">
                    <strong>Buat kata sandi baru.</strong>
                    <p>Gunakan minimal 8 karakter agar akun Anda tetap aman dan mudah diakses kembali.</p>
                </div>
            </div>
            <div class="auth-form-panel">
                <span class="eyebrow">Reset Password</span>
                <h1>Atur ulang kata sandi akun Anda.</h1>
                <form class="form-grid" method="POST" action="{{ route('password.update') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <label>
                        <span>Email</span>
                        <input type="email" name="email" value="{{ $email }}" placeholder="contoh@email.com">
                        @error('email')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>
                    <label>
                        <span>Password Baru</span>
                        <input type="password" name="password" placeholder="••••••••">
                        @error('password')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>
                    <label>
                        <span>Konfirmasi Password Baru</span>
                        <input type="password" name="password_confirmation" placeholder="••••••••">
                    </label>
                    <button class="btn btn-dark" type="submit">Simpan Password Baru</button>
                </form>
            </div>
        </section>
    </div>
@endsection

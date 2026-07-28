@extends('themes.dominance.layouts.app', ['title' => 'Lupa Password · Groomify Barbershop', 'hideChrome' => true])

@section('content')
    <section class="auth-page">
        <div class="auth-art" aria-hidden="true">
            <div class="auth-art-copy">
                <strong>Groomify Barbershop</strong>
                <span>Rasakan pengalaman cukur rambut premium dengan pelayanan profesional dan fasilitas terbaik.</span>
            </div>
        </div>

        <div class="auth-form-wrap">
            <div class="auth-form-card">
                <a class="auth-back" href="{{ route('home') }}">← Kembali ke Beranda</a>
                <div class="auth-heading">
                    <h1>Lupa Kata Sandi?</h1>
                    <p>Masukkan email akun Anda untuk menerima link reset password.</p>
                </div>

                @if (session('status'))
                    <div class="auth-alert">{{ session('status') }}</div>
                @endif

                <form class="auth-form" method="POST" action="{{ route('password.email') }}">
                    @csrf

                    <label class="field-group">
                        <span>ALAMAT EMAIL</span>
                        <div class="field-control">
                            <span class="field-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                            </span>
                            <input type="email" name="email" value="{{ old('email') }}" placeholder="contoh@email.com" autocomplete="email">
                        </div>
                        @error('email')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>

                    <button class="btn btn-gold auth-submit" type="submit">KIRIM LINK RESET</button>
                </form>
            </div>
        </div>
    </section>
@endsection

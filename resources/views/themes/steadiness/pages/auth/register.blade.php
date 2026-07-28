@extends('themes.steadiness.layouts.app', ['title' => 'Daftar · GROOMIFY'])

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
                <span class="eyebrow">Buat Akun Baru</span>
                <h1>Lengkapi data diri Anda untuk memulai reservasi.</h1>
                <form class="form-grid two-columns" method="POST" action="{{ route('register.store') }}">
                    @csrf
                    <label class="full-span">
                        <span>Nama Lengkap</span>
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="Masukkan nama lengkap Anda">
                        @error('name')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>
                    <label class="full-span">
                        <span>Email</span>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="contoh@email.com">
                        @error('email')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>
                    <label class="full-span">
                        <span>Nomor WhatsApp</span>
                        <input type="text" name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxx">
                        @error('phone')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>
                    <label class="full-span">
                        <span>Username</span>
                        <input type="text" name="username" value="{{ old('username') }}" placeholder="username Anda">
                        @error('username')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>
                    <label>
                        <span>Password</span>
                        <input type="password" name="password" placeholder="••••••••">
                        @error('password')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>
                    <label>
                        <span>Konfirmasi Password</span>
                        <input type="password" name="password_confirmation" placeholder="••••••••">
                    </label>
                    <label class="auth-checkbox full-span">
                        <input type="checkbox" checked>
                        <span>Saya menyetujui <a href="#">Syarat & Ketentuan</a> serta <a href="#">Kebijakan Privasi</a> Groomify.</span>
                    </label>
                    <button class="btn btn-dark full-span" type="submit">Daftar</button>
                </form>
            </div>
        </section>
    </div>
@endsection

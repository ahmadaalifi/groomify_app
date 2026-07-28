@extends('themes.dominance.layouts.app', ['title' => 'Beri Penilaian · Groomify Barbershop'])

@section('content')
    <div class="site-container detail-page">
        <a class="back-link" href="{{ route('history.index') }}">← Kembali ke Riwayat Reservasi</a>

        <div class="page-heading">
            <h1>Detail Reservasi</h1>
            <p>Terima kasih telah mempercayakan penampilan Anda kepada kami.</p>
        </div>

        <div class="detail-grid">
            <aside class="reservation-card-hifi">
                <div class="reservation-card-photo capster-photo--{{ $reservation->barber->slug }}">
                    <span @class([
                        'status-badge-detail',
                        'is-confirmed' => $reservation->status === 'Terkonfirmasi',
                        'is-waiting' => $reservation->status === 'Menunggu Pembayaran' || $reservation->status === 'Menunggu',
                        'is-done' => $reservation->status === 'Selesai',
                        'is-cancelled' => $reservation->status === 'Dibatalkan',
                    ])>{{ strtoupper($reservation->status === 'Menunggu Pembayaran' ? 'Menunggu' : $reservation->status) }}</span>
                </div>
                <div class="reservation-card-body">
                    <span>LAYANAN</span>
                    <h2>{{ $reservation->service->display_name }}</h2>
                    <div class="reservation-card-meta">
                        <div>
                            <span>CAPSTER</span>
                            <strong>{{ $reservation->barber->detail_name }}</strong>
                        </div>
                        <div>
                            <span>TANGGAL</span>
                            <strong>{{ $reservation->reserved_at->translatedFormat('d M Y') }}</strong>
                        </div>
                    </div>
                    <div class="reservation-total-box">
                        <span>TOTAL PEMBAYARAN</span>
                        <strong>IDR {{ number_format($reservation->total, 0, ',', '.') }}</strong>
                    </div>
                </div>
            </aside>

            <section class="review-panel-hifi">
                <h2>BERIKAN PENILAIAN</h2>
                <p>Bagikan pengalaman Anda untuk membantu kami meningkatkan kualitas layanan.</p>

                <form method="POST" action="{{ route('reservations.review.store', $reservation) }}">
                    @csrf
                    <div class="review-field">
                        <span>RATING CAPSTER</span>
                        <div class="star-picker">
                            @for ($i = 1; $i <= 5; $i++)
                                <label>
                                    <input type="radio" name="rating" value="{{ $i }}" @checked(old('rating') == $i) required>
                                    <span>☆</span>
                                </label>
                            @endfor
                        </div>
                        @error('rating')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="review-field">
                        <span>APA YANG ANDA SUKAI?</span>
                        <div class="review-tags">
                            <button type="button">Presisi</button>
                            <button type="button">Keramahan</button>
                            <button type="button">Kebersihan</button>
                            <button type="button">Ketepatan Waktu</button>
                        </div>
                    </div>

                    <label class="review-field">
                        <span>ULASAN ANDA</span>
                        <textarea name="comment" placeholder="Tulis ulasan Anda di sini...">{{ old('comment') }}</textarea>
                        @error('comment')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>

                    <button class="btn btn-cream review-submit" type="submit">KIRIM ULASAN</button>
                </form>
            </section>
        </div>
    </div>
@endsection

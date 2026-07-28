@extends('themes.dominance.layouts.app', ['title' => 'Detail Reservasi · Groomify Barbershop'])

@section('content')
    <div class="site-container detail-page">
        <a class="back-link" href="{{ route('history.index') }}">← Kembali ke Riwayat Reservasi</a>

        <div class="page-heading">
            <h1>Detail Reservasi</h1>
            <p>Terima kasih telah mempercayakan penampilan Anda kepada kami.</p>
        </div>

        <div class="detail-grid">
            <article class="reservation-mobile-ticket">
                <div class="reservation-mobile-head">
                    <span>#SB-{{ str_pad((string) (8700 + $reservation->id), 4, '0', STR_PAD_LEFT) }}</span>
                    <span @class([
                        'reservation-mobile-status',
                        'is-confirmed' => $reservation->status === 'Terkonfirmasi',
                        'is-waiting' => $reservation->status === 'Menunggu Pembayaran' || $reservation->status === 'Menunggu',
                        'is-done' => $reservation->status === 'Selesai',
                        'is-cancelled' => $reservation->status === 'Dibatalkan',
                    ])>{{ $reservation->status === 'Menunggu Pembayaran' ? 'Menunggu' : $reservation->status }}</span>
                </div>

                <div class="reservation-mobile-service">
                    <span>Layanan</span>
                    <h2>{{ $reservation->service->display_name }}</h2>
                </div>

                <div class="reservation-mobile-capster">
                    <span class="reservation-mobile-avatar capster-avatar--{{ $reservation->barber->slug }}"></span>
                    <div>
                        <span>Capster</span>
                        <strong>{{ $reservation->barber->detail_name }}</strong>
                    </div>
                </div>

                <div class="reservation-mobile-meta">
                    <div>
                        <span>Tanggal</span>
                        <strong>{{ $reservation->reserved_at->translatedFormat('d M Y') }}</strong>
                    </div>
                    <div>
                        <span>Jam</span>
                        <strong>{{ $reservation->reserved_at->format('H:i') }}–{{ $reservation->ends_at->format('H:i') }}</strong>
                    </div>
                </div>

                <div class="reservation-mobile-total">
                    <span>Total</span>
                    <strong>IDR {{ number_format($reservation->total, 0, ',', '.') }}</strong>
                </div>
            </article>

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
                            <span>TANGGAL & WAKTU</span>
                            <strong>{{ $reservation->reserved_at->translatedFormat('d M Y') }}<br>{{ $reservation->reserved_at->format('H:i') }} - {{ $reservation->ends_at->format('H:i') }} WIB</strong>
                        </div>
                    </div>
                    <div class="reservation-total-box">
                        <span>TOTAL PEMBAYARAN</span>
                        <strong>IDR {{ number_format($reservation->total, 0, ',', '.') }}</strong>
                    </div>
                </div>
            </aside>

            <section class="review-panel-hifi">
                @php
                    $hasReview = (bool) $reservation->review;
                @endphp
                <h2>{{ $canReview ? 'Penilaian Layanan' : ($hasReview ? 'Ulasan Anda' : 'Penilaian Belum Tersedia') }}</h2>
                <p>
                    @if ($canReview)
                        Bagikan pengalaman Anda untuk membantu kami meningkatkan kualitas layanan.
                    @elseif ($hasReview)
                        Terima kasih sudah memberikan penilaian untuk sesi ini.
                    @else
                        Penilaian baru bisa diberikan setelah status reservasi menjadi selesai.
                    @endif
                </p>

                @if ($canReview)
                    <form method="POST" action="{{ route('reservations.review.store', $reservation) }}">
                        @csrf
                        <div class="review-field">
                            <span>Rating capster</span>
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
                            <span>Yang Anda sukai</span>
                            <div class="review-tags">
                                <button type="button">Presisi</button>
                                <button type="button">Keramahan</button>
                                <button type="button">Kebersihan</button>
                                <button type="button">Ketepatan Waktu</button>
                            </div>
                        </div>

                        <label class="review-field">
                            <span>Ulasan Anda</span>
                            <textarea name="comment" placeholder="Tulis ulasan Anda di sini...">{{ old('comment') }}</textarea>
                            @error('comment')
                                <small class="field-error">{{ $message }}</small>
                            @enderror
                        </label>

                        <button class="btn btn-cream review-submit" type="submit">KIRIM ULASAN</button>
                    </form>
                @elseif ($hasReview)
                    @php
                        $selectedTags = [];
                        $commentDisplay = $reservation->review?->comment ?? '';
                        if ($reservation->review && preg_match('/^\[Layanan disukai:\s*([^\]]+)\]/', $reservation->review->comment, $matches)) {
                            $selectedTags = array_map('trim', explode(',', $matches[1]));
                            if (preg_match('/^\[Layanan disukai:\s*[^\]]+\]\s*(.*)$/s', $reservation->review->comment, $commentMatches)) {
                                $commentDisplay = trim($commentMatches[1]);
                            }
                        }
                    @endphp
                    <div class="review-readonly-stack">
                        <div class="review-field">
                            <span>Rating capster</span>
                            <div class="star-display">
                                @for ($i = 1; $i <= 5; $i++)
                                    <span>{{ $reservation->review && $i <= $reservation->review->rating ? '★' : '☆' }}</span>
                                @endfor
                            </div>
                        </div>
                        <div class="review-field">
                            <span>Yang Anda sukai</span>
                            <div class="review-tags">
                                <button type="button" @class(['is-selected' => in_array('Presisi', $selectedTags, true)])>Presisi</button>
                                <button type="button" @class(['is-selected' => in_array('Keramahan', $selectedTags, true)])>Keramahan</button>
                                <button type="button" @class(['is-selected' => in_array('Kebersihan', $selectedTags, true)])>Kebersihan</button>
                                <button type="button" @class(['is-selected' => in_array('Ketepatan Waktu', $selectedTags, true)])>Ketepatan Waktu</button>
                            </div>
                        </div>
                        <div class="review-field">
                            <span>Ulasan Anda</span>
                            <textarea readonly>{{ $commentDisplay ?: 'Reservasi ini belum bisa dinilai.' }}</textarea>
                        </div>
                    </div>
                @else
                    <div class="review-unavailable">
                        <span @class([
                            'history-status',
                            'is-confirmed' => $reservation->status === 'Terkonfirmasi',
                            'is-waiting' => $reservation->status === 'Menunggu Pembayaran' || $reservation->status === 'Menunggu',
                            'is-done' => $reservation->status === 'Selesai',
                            'is-cancelled' => $reservation->status === 'Dibatalkan',
                        ])>{{ $reservation->status === 'Menunggu Pembayaran' ? 'Menunggu' : $reservation->status }}</span>
                        <strong>
                            @if ($reservation->status === 'Terkonfirmasi')
                                Sesi Anda masih terkonfirmasi.
                            @elseif ($reservation->status === 'Dibatalkan')
                                Reservasi dibatalkan.
                            @elseif ($reservation->payment_status !== 'Lunas')
                                Selesaikan pembayaran terlebih dahulu.
                            @else
                                Penilaian belum bisa dilakukan.
                            @endif
                        </strong>
                        <p>
                            @if ($reservation->status === 'Terkonfirmasi')
                                Anda dapat memberi penilaian setelah sesi pencukuran selesai.
                            @elseif ($reservation->status === 'Dibatalkan')
                                Reservasi yang dibatalkan tidak dapat diberi penilaian.
                            @elseif ($reservation->payment_status !== 'Lunas')
                                Penilaian akan tersedia setelah pembayaran lunas dan sesi selesai.
                            @else
                                Silakan cek kembali setelah status reservasi diperbarui menjadi selesai.
                            @endif
                        </p>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection

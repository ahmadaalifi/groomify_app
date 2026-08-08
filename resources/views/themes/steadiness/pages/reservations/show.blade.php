@extends('themes.steadiness.layouts.app', ['title' => 'Detail Reservasi · GROOMIFY'])

@section('content')
    <div class="container page-stack reservation-detail-page">
        <section class="page-intro">
            <a class="back-link back-link-strong" href="{{ route('history.index') }}">← Kembali ke Riwayat Reservasi</a>
            <span class="eyebrow">Detail Reservasi</span>
            <h1>Order ID #{{ $reservation->booking_code }}</h1>
        </section>

        <div class="reservation-detail-grid">
            <section class="panel panel-light reservation-main-card">
                <div class="reservation-identity">
                    <div class="reservation-photo capster-photo--{{ $reservation->barber->slug }}"></div>
                    <div class="reservation-copy">
                        <span class="eyebrow">Reservasi Aktif</span>
                        <h2>{{ $reservation->service->name }}</h2>
                        <p>Capster: <strong>{{ $reservation->barber->name }}</strong></p>
                    </div>
                    <span @class([
                        'status-chip',
                        'status-chip-success' => $reservation->status === 'Selesai',
                        'status-chip-danger' => $reservation->status === 'Dibatalkan',
                        'status-chip-warning' => $reservation->status !== 'Selesai' && $reservation->status !== 'Dibatalkan',
                    ])>{{ $reservation->status }}</span>
                </div>
                <div class="reservation-meta-grid">
                    <div>
                        <span>Tanggal</span>
                        <strong>{{ $reservation->reserved_at->translatedFormat('d M Y') }}</strong>
                    </div>
                    <div>
                        <span>Waktu</span>
                        <strong>{{ $reservation->reserved_at->format('H:i') }} - {{ $reservation->ends_at->format('H:i') }}</strong>
                    </div>
                </div>
                <div class="reservation-location-card">
                    <span>Lokasi</span>
                    <p class="reservation-location">Jl. Komp. Permata Buah Batu Ruko 1 No.1, Lengkong, Kec. Bojongsoang, Kabupaten Bandung, Jawa Barat 40287</p>
                </div>

                @php
                    $waitTimeText = $reservation->estimatedWaitTime();
                    $showWaitTime = $reservation->isConfirmedOrPaid()
                        && ! in_array($reservation->status, ['Selesai', 'Dibatalkan'], true)
                        && $waitTimeText;
                @endphp

                @if ($reservation->payment_status === 'Menunggu' && $reservation->can_continue_payment)
                    <div class="reservation-status-note">
                        <span class="eyebrow">Menunggu Pembayaran</span>
                        <strong>Selesaikan pembayaran dalam {{ gmdate('i:s', $reservation->payment_seconds_left) }}.</strong>
                    </div>
                @elseif ($showWaitTime)
                    <div class="reservation-status-note reservation-status-note-wait" data-wait-container>
                        <span class="eyebrow">Waktu Tunggu</span>
                        <strong class="wait-time-card-value" data-wait-countdown="{{ $reservation->reserved_at->timestamp }}" data-ends-timestamp="{{ $reservation->ends_at->timestamp }}">
                            {{ $waitTimeText }}
                        </strong>
                        <p>Reservasi Anda sudah aktif. Datang sesuai jadwal agar layanan berjalan lancar.</p>
                    </div>
                @endif

                <section class="service-detail-list">
                    <h3>Rincian Layanan</h3>
                    <div class="service-detail-grid">
                        @foreach ($reservation->service->included_items as $item)
                            <div class="service-detail-item">
                                <strong>{{ $item }}</strong>
                                <span>{{ floor($reservation->service->duration_minutes / max(count($reservation->service->included_items), 1)) }} Menit</span>
                            </div>
                        @endforeach
                    </div>
                </section>
            </section>

            <aside class="summary-card summary-card-payment">
                <h2>Ringkasan Pembayaran</h2>
                <div class="bill-stack">
                    <div class="mini-row"><span>Harga Layanan</span><strong>Rp {{ number_format($reservation->subtotal, 0, ',', '.') }}</strong></div>
                    <div class="mini-row"><span>Platform Fee ({{ $reservation->platform_fee_percent }}%)</span><strong>Rp {{ number_format($reservation->platform_fee_amount, 0, ',', '.') }}</strong></div>
                    <div class="mini-row"><span>Service Fee</span><strong>Rp {{ number_format($reservation->service_fee_amount, 0, ',', '.') }}</strong></div>
                    <div class="mini-row"><span>Metode Pembayaran</span><strong>{{ $reservation->payment_method }}</strong></div>
                    <div class="mini-row"><span>Status Pembayaran</span><strong>{{ $reservation->payment_status }}</strong></div>
                </div>
                <div class="mini-row total-row"><span>Total</span><strong>Rp {{ number_format($reservation->total, 0, ',', '.') }}</strong></div>
                @if ($reservation->can_continue_payment)
                    <div class="detail-action-stack">
                        <a class="btn btn-dark btn-detail-action" href="{{ route('booking.payment', ['reservation' => $reservation->id]) }}">Lanjut Bayar</a>
                        <form method="POST" action="{{ route('booking.payment.cancel.current') }}" onsubmit="return confirm('Batalkan pemesanan ini? Pembayaran belum berhasil dan reservasi akan dihentikan.');">
                            @csrf
                            <input type="hidden" name="reservation" value="{{ $reservation->id }}">
                            <button class="btn btn-outline btn-detail-action" type="submit">Batalkan</button>
                        </form>
                    </div>
                @elseif ($canReview)
                    <div class="review-cta-card">
                        <span class="service-subtitle">Reservasi Selesai</span>
                        <strong>Bagikan pengalaman Anda bersama {{ $reservation->barber->name }}.</strong>
                        <button class="btn btn-dark btn-detail-action" type="button" data-open-review-modal="review-modal-{{ $reservation->id }}">Beri Review</button>
                    </div>
                @elseif ($reservation->review)
                    <div class="review-cta-card review-cta-card-readonly">
                        <span class="service-subtitle">Ulasan Anda</span>
                        <strong>★ {{ number_format($reservation->review->rating, 1) }} / 5</strong>
                        <p>{{ $reservation->review->title ?: 'Terimakasih sudah memberikan ulasan.' }}</p>
                    </div>
                @endif
                <div class="detail-action-stack">
                    <a class="btn btn-gold btn-detail-action" href="{{ route('booking.services') }}">Pesan Lagi</a>
                    <a class="btn btn-outline btn-detail-action" href="{{ route('history.index') }}">Lihat Riwayat</a>
                </div>
            </aside>
        </div>

        @if ($canReview)
            @include('themes.steadiness.partials.review-modal', ['reservation' => $reservation])
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const updateWaitTimes = () => {
                document.querySelectorAll('[data-wait-countdown]').forEach((element) => {
                    const startTimestamp = parseInt(element.dataset.waitCountdown, 10) * 1000;
                    const endTimestamp = element.dataset.endsTimestamp ? parseInt(element.dataset.endsTimestamp, 10) * 1000 : null;
                    const now = Date.now();
                    const container = element.closest('[data-wait-container]');

                    if (endTimestamp && now > endTimestamp) {
                        if (container) {
                            container.style.display = 'none';
                        }
                        return;
                    }

                    if (now >= startTimestamp) {
                        element.textContent = 'Waktu layanan tiba';
                        return;
                    }

                    const totalSeconds = Math.floor((startTimestamp - now) / 1000);
                    const days = Math.floor(totalSeconds / 86400);
                    const hours = Math.floor((totalSeconds % 86400) / 3600);
                    const minutes = Math.floor((totalSeconds % 3600) / 60);
                    const parts = [];

                    if (days > 0) {
                        parts.push(`${days} Hari`);
                    }

                    if (hours > 0) {
                        parts.push(`${hours} Jam`);
                    }

                    if (minutes > 0 || parts.length === 0) {
                        parts.push(`${minutes} Menit`);
                    }

                    element.textContent = parts.join(' ');
                });
            };

            updateWaitTimes();
            setInterval(updateWaitTimes, 10000);
        });
    </script>
@endsection

@extends('layouts.app', ['title' => 'Detail Reservasi · GROOMIFY'])

@section('content')
    <div class="container page-stack reservation-detail-page">
        <section class="page-intro">
            <a class="back-link" href="{{ route('dashboard') }}">← Kembali ke Dashboard</a>
            <span class="eyebrow">Detail Reservasi</span>
            <h1>Order ID #GRM-{{ str_pad((string) $reservation->id, 4, '0', STR_PAD_LEFT) }}</h1>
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
                    <div class="mini-row"><span>Biaya Layanan</span><strong>Rp {{ number_format($reservation->fee, 0, ',', '.') }}</strong></div>
                    <div class="mini-row"><span>Metode Pembayaran</span><strong>{{ $reservation->payment_method }}</strong></div>
                </div>
                <div class="mini-row total-row"><span>Total</span><strong>Rp {{ number_format($reservation->total, 0, ',', '.') }}</strong></div>
                @if ($canReview)
                    <a class="btn btn-outline" href="{{ route('reservations.review.create', $reservation) }}">Beri Review</a>
                @endif
                <a class="btn btn-gold" href="{{ route('booking.services') }}">Pesan Lagi</a>
            </aside>
        </div>
    </div>
@endsection

@extends('themes.influence.layouts.app', ['title' => 'Pembayaran · Groomify'])

@section('content')
<div class="container page-stack reservation-detail-page-new">
    <div class="reservation-header-row">
        <div class="reservation-title-group">
            <a class="back-link-new" href="{{ route('history.index') }}" style="font-size: 0.75rem; font-weight: 700; color: #8c8577; letter-spacing: 0.05em; text-decoration: none;">← KEMBALI KE RIWAYAT</a>
            <h1 class="reservation-id-title">#{{ $reservation->booking_code }}</h1>
        </div>
        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
            <div class="reservation-status-badge {{ $reservation->payment_status === 'Lunas' ? 'is-paid' : ($reservation->status === 'Dibatalkan' ? 'is-cancelled' : 'is-unpaid') }}">
                @if ($reservation->status === 'Dibatalkan')
                    <span class="badge-icon">✕</span> DIBATALKAN
                @elseif ($reservation->payment_status === 'Lunas')
                    <span class="badge-icon">✓</span> LUNAS
                @else
                    <span class="badge-icon">💵</span> MENUNGGU PEMBAYARAN
                @endif
            </div>
        </div>
    </div>

    <div class="reservation-grid-layout">
        <div class="reservation-main-column">
            <div class="detail-card-panel">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px;">
                    <div>
                        <span style="font-size: 0.72rem; font-weight: 600; color: #8c8577; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-bottom: 6px;">KATEGORI LAYANAN</span>
                        <h2 style="font-size: 1.8rem; font-weight: bold; color: var(--gold); margin: 0;">{{ $reservation->service->name }}</h2>
                    </div>
                    <span style="font-size: 2.2rem; color: #37332a; line-height: 1;">✂</span>
                </div>

                <p style="margin-bottom: 32px; font-size: 0.88rem; line-height: 1.6; color: #9d968b;">{{ $reservation->service->benefit }}</p>

                <div class="reservation-split-row" style="margin-bottom: 32px;">
                    <div>
                        <span style="font-size: 0.72rem; font-weight: 600; color: #8c8577; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-bottom: 8px;">WAKTU</span>
                        <div style="display: flex; align-items: center; gap: 8px; font-size: 1.25rem; font-weight: bold; color: #eee;">
                            <span style="color: var(--gold); font-size: 1.2rem;">⏱</span> {{ $reservation->reserved_at->format('H:i') }} - {{ $reservation->ends_at->format('H:i') }}
                        </div>
                    </div>
                    <div>
                        <span style="font-size: 0.72rem; font-weight: 600; color: #8c8577; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-bottom: 8px;">TANGGAL</span>
                        <div style="display: flex; align-items: center; gap: 8px; font-size: 1.25rem; font-weight: bold; color: #eee;">
                            <span style="color: var(--gold); font-size: 1.2rem;">📅</span> {{ $reservation->reserved_at->translatedFormat('d F Y') }}
                        </div>
                    </div>
                </div>

                <div style="height: 1px; background: #232323; margin: 32px 0;"></div>

                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
                    <div style="display: flex; align-items: center; gap: 16px;">
                        <div class="capster-photo--{{ $reservation->capster->slug }}" style="width: 54px; height: 54px; border-radius: 6px; background-size: cover; background-position: center; border: 1px solid #3c3523;"></div>
                        <div>
                            <span style="font-size: 0.65rem; font-weight: 600; color: #8c8577; letter-spacing: 0.08em; display: block; margin-bottom: 2px; text-transform: uppercase;">CAPSTER YANG DITUGASKAN</span>
                            <h4 style="font-size: 1.15rem; font-weight: bold; color: #eee; margin: 0;">{{ $reservation->capster->name }}</h4>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px; font-size: 0.85rem; color: #8c8577;">
                        <span style="color: var(--gold);">★</span> {{ number_format($reservation->capster->average_rating, 1) }} ({{ $reservation->capster->reviews_count }} Ulasan)
                    </div>
                </div>
            </div>
        </div>

        <div class="reservation-sidebar-column">
            <div class="summary-card-payment-new">
                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 24px;">
                    <h3 style="margin: 0; font-size: 1.2rem; font-weight: bold; color: #eee;">Ringkasan</h3>
                    <span style="font-size: 0.72rem; color: #8c8577;">ID: {{ str_pad((string) $reservation->id, 4, '0', STR_PAD_LEFT) }}</span>
                </div>

                <div class="payment-bill-stack-new">
                    <div class="bill-row-new">
                        <span>Layanan ({{ $reservation->service->name }})</span>
                        <strong>Rp {{ number_format($reservation->subtotal, 0, ',', '.') }}</strong>
                    </div>
                    <div class="bill-row-new">
                        <span>Platform Fee ({{ $reservation->platform_fee_percent }}%)</span>
                        <strong>Rp {{ number_format($reservation->platform_fee_amount, 0, ',', '.') }}</strong>
                    </div>
                    <div class="bill-row-new">
                        <span>Service Fee</span>
                        <strong>Rp {{ number_format($reservation->service_fee_amount, 0, ',', '.') }}</strong>
                    </div>
                </div>

                <div style="height: 1px; background: #282828; margin: 20px 0;"></div>

                <div class="total-row-new" style="margin-bottom: 24px; border: 0; padding: 0;">
                    <span style="font-size: 0.65rem; color: #8c8577; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-bottom: 4px;">TOTAL</span>
                    <strong class="total-amount-gold-new" style="font-size: 1.8rem; font-weight: bold; color: var(--gold);">Rp {{ number_format($reservation->total, 0, ',', '.') }}</strong>
                </div>

                @if ($reservation->can_continue_payment)
                    <div style="margin-top: 16px; margin-bottom: 8px; text-align: center; width: 100%;">
                        <span class="countdown-badge" style="padding: 8px 16px !important; font-size: 0.8rem !important; width: 100% !important; justify-content: center !important;" data-remaining-seconds="{{ max(0, $reservation->payment_seconds_left) }}">
                            ⏱ Sisa Waktu Bayar: <span class="countdown-timer">--:--</span>
                        </span>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 16px; width: 100%;">
                        <a class="btn btn-gold btn-pay-now-new" style="margin: 0 !important; width: 100% !important; min-width: 0 !important; min-height: 44px !important; display: flex; align-items: center; justify-content: center;" href="{{ $reservation->payment_url ?: route('reservations.payment.confirm', $reservation) }}">Bayar Sekarang</a>
                        <form action="{{ route('booking.payment.cancel.current') }}" method="POST" style="width: 100%;">
                            @csrf
                            <input type="hidden" name="reservation" value="{{ $reservation->id }}">
                            <button type="submit" class="btn btn-outline btn-cancel" style="min-width: 0 !important; width: 100% !important; min-height: 44px !important;" onclick="return confirm('Apakah Anda yakin ingin membatalkan reservasi ini?')">Batalkan</button>
                        </form>
                    </div>
                @elseif ($reservation->payment_status === 'Lunas')
                    <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 16px; width: 100%;">
                        <a class="btn btn-gold" style="margin: 0 !important; width: 100% !important; min-width: 0 !important; min-height: 44px !important; display: flex; align-items: center; justify-content: center;" href="{{ route('reservations.current') }}">Lihat Detail Reservasi</a>
                    </div>
                @else
                    <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 16px; width: 100%;">
                        <a class="btn btn-gold" style="margin: 0 !important; width: 100% !important; min-width: 0 !important; min-height: 44px !important; display: flex; align-items: center; justify-content: center;" href="{{ route('booking.services') }}">Pesan Kembali</a>
                    </div>
                @endif

                <p class="payment-note-new" style="margin-top: 24px;">Pembayaran aman melalui gateway terenkripsi.</p>
                <div class="payment-icons-row-new" style="margin-bottom: 24px;">
                    <span class="payment-icon-item">💳</span>
                    <span class="payment-icon-item">🏦</span>
                    <span class="payment-icon-item">🏛️</span>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
(() => {
    document.querySelectorAll('[data-remaining-seconds]').forEach((element) => {
        let remaining = Number.parseInt(element.dataset.remainingSeconds || '0', 10);
        const timer = element.querySelector('.countdown-timer');

        if (!timer) {
            return;
        }

        const render = () => {
            const minutes = Math.floor(Math.max(remaining, 0) / 60);
            const seconds = Math.max(remaining, 0) % 60;
            timer.textContent = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
        };

        render();

        if (remaining <= 0) {
            return;
        }

        const tick = () => {
            remaining -= 1;
            render();

            if (remaining <= 0) {
                window.location.reload();
                return;
            }

            window.setTimeout(tick, 1000);
        };

        window.setTimeout(tick, 1000);
    });
})();
</script>
@endsection

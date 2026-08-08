@extends('themes.dominance.layouts.app', ['title' => 'Informasi Pembayaran · Groomify Barbershop'])

@section('content')
    <div class="site-container payment-page">
        <a class="back-link" href="{{ route('history.index') }}">← Kembali ke Riwayat Reservasi</a>

        @if ($errors->any())
            <div class="booking-alert payment-alert">{{ $errors->first() }}</div>
        @endif

        <div class="page-heading">
            <h1>Informasi Pembayaran</h1>
            <p>Selesaikan pembayaran untuk mengonfirmasi reservasi Anda.</p>
        </div>

        <div class="payment-grid">
            <div class="payment-left">
                <section>
                    <div class="step-heading step-heading-dark">
                        <span>1</span>
                        <h2>Detail Reservasi</h2>
                    </div>

                    <div class="payment-detail-box">
                        <div class="payment-service-info">
                            <span>LAYANAN</span>
                            <h3>{{ $payment['reservation']['service'] }}</h3>
                            <strong>{{ str_replace('Rp ', 'IDR ', $payment['reservation']['subtotal']) }}</strong>
                        </div>
                        <div class="payment-time-info">
                            <span>WAKTU & TANGGAL</span>
                            <p>{{ $payment['reservation']['date_label'] }}</p>
                            <p>{{ $payment['reservation']['time_label'] }} · {{ $payment['reservation']['duration'] }}</p>
                        </div>
                        <div class="payment-barber-info">
                            <span>CAPSTER</span>
                            <div class="payment-barber">
                                <span class="table-capster-avatar capster-avatar--{{ $payment['reservation']['capster_slug'] }}"></span>
                                <strong>{{ $payment['reservation']['capster'] }}</strong>
                            </div>
                        </div>
                        <div class="payment-location-info">
                            <span>LOKASI</span>
                            <p>{{ $payment['reservation']['place'] }}</p>
                        </div>
                        <span class="payment-detail-watermark">✂</span>
                    </div>
                </section>

                <section>
                    <div class="step-heading step-heading-dark">
                        <span>2</span>
                        <h2>Lanjut ke Payment Gateway</h2>
                    </div>

                    <div class="qris-panel">
                        <h3>Checkout akan dibuka di gateway pembayaran</h3>
                        <ul>
                            <li>Tekan tombol bayar untuk membuka halaman payment gateway.</li>
                            <li>Pilih metode QRIS di halaman gateway dan selesaikan pembayaran di sana.</li>
                            <li>Setelah berhasil, status reservasi akan diperbarui otomatis.</li>
                        </ul>
                    </div>
                </section>
            </div>

            <aside class="payment-summary-dark">
                <h2>Ringkasan<br>Pesanan</h2>
                <div class="summary-line">
                    <span>Subtotal</span>
                    <strong>{{ str_replace('Rp ', 'IDR ', $payment['reservation']['subtotal']) }}</strong>
                </div>
                <div class="summary-line">
                    <span>Service Fee</span>
                    <strong>{{ str_replace('Rp ', 'IDR ', $payment['reservation']['service_fee']) }}</strong>
                </div>
                <div class="summary-line">
                    <span>Platform Fee ({{ $payment['reservation']['platform_fee_percent'] }}%)</span>
                    <strong>{{ str_replace('Rp ', 'IDR ', $payment['reservation']['platform_fee']) }}</strong>
                </div>
                <div class="summary-total-block">
                    <span>TOTAL<br>PEMBAYARAN</span>
                    <strong class="summary-grand-total">
                        <span>IDR</span>
                        <span>{{ str_replace('Rp ', '', $payment['reservation']['total']) }}</span>
                    </strong>
                </div>
                <a class="btn btn-gold payment-submit" href="{{ $reservation->payment_url ?: route('reservations.payment.confirm', $reservation) }}">BAYAR SEKARANG</a>
                <p>Anda akan diarahkan ke payment gateway aman untuk menyelesaikan transaksi.</p>
            </aside>
        </div>
    </div>
@endsection

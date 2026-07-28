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
                        <h2>Pembayaran QRIS</h2>
                    </div>

                    <div class="qris-panel">
                        <h3>Pindai Kode QR Untuk Membayar</h3>
                        <div class="qris-code-card">
                            <div class="qris-code" aria-hidden="true">
                                <svg viewBox="0 0 132 132" role="img" focusable="false">
                                    <rect width="132" height="132" fill="#e9e9e9"/>
                                    <rect x="14" y="14" width="34" height="34" fill="#050505"/>
                                    <rect x="21" y="21" width="20" height="20" fill="#e9e9e9"/>
                                    <rect x="26" y="26" width="10" height="10" fill="#050505"/>
                                    <rect x="84" y="14" width="34" height="34" fill="#050505"/>
                                    <rect x="91" y="21" width="20" height="20" fill="#e9e9e9"/>
                                    <rect x="96" y="26" width="10" height="10" fill="#050505"/>
                                    <rect x="14" y="84" width="34" height="34" fill="#050505"/>
                                    <rect x="21" y="91" width="20" height="20" fill="#e9e9e9"/>
                                    <rect x="26" y="96" width="10" height="10" fill="#050505"/>
                                    <rect x="56" y="18" width="10" height="10" fill="#050505"/>
                                    <rect x="70" y="18" width="6" height="20" fill="#050505"/>
                                    <rect x="54" y="38" width="18" height="8" fill="#050505"/>
                                    <rect x="78" y="54" width="10" height="10" fill="#050505"/>
                                    <rect x="92" y="58" width="24" height="8" fill="#050505"/>
                                    <rect x="52" y="58" width="18" height="8" fill="#050505"/>
                                    <rect x="64" y="68" width="8" height="26" fill="#050505"/>
                                    <rect x="78" y="76" width="14" height="8" fill="#050505"/>
                                    <rect x="98" y="76" width="8" height="22" fill="#050505"/>
                                    <rect x="54" y="102" width="12" height="12" fill="#050505"/>
                                    <rect x="76" y="100" width="8" height="18" fill="#050505"/>
                                    <rect x="90" y="108" width="24" height="8" fill="#050505"/>
                                    <rect x="34" y="58" width="10" height="10" fill="#050505"/>
                                    <rect x="18" y="58" width="8" height="18" fill="#050505"/>
                                    <rect x="32" y="70" width="22" height="8" fill="#050505"/>
                                    <rect x="108" y="88" width="10" height="10" fill="#050505"/>
                                </svg>
                            </div>
                            <strong>QRIS Checkout</strong>
                            <p>{{ str_replace('Rp ', 'IDR ', $payment['reservation']['total']) }}</p>
                        </div>
                        <ul>
                            <li>Buka aplikasi pembayaran pilihan Anda.</li>
                            <li>Pindai kode QR dan pastikan nominal sesuai.</li>
                            <li>Setelah berhasil, sistem mengonfirmasi reservasi otomatis.</li>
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
                    <span>Platform Tax</span>
                    <strong>{{ str_replace('Rp ', 'IDR ', $payment['reservation']['platform_tax']) }}</strong>
                </div>
                <div class="summary-total-block">
                    <span>TOTAL<br>PEMBAYARAN</span>
                    <strong class="summary-grand-total">
                        <span>IDR</span>
                        <span>{{ str_replace('Rp ', '', $payment['reservation']['total']) }}</span>
                    </strong>
                </div>
                <form method="POST" action="{{ route('reservations.payment.confirm', $reservation) }}">
                    @csrf
                    <button class="btn btn-gold payment-submit" type="submit">BAYAR SEKARANG</button>
                </form>
                <p>Transaksi diproses melalui checkout QRIS yang aman.</p>
            </aside>
        </div>
    </div>
@endsection

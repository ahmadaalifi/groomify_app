@extends('layouts.app', ['title' => 'Pembayaran · GROOMIFY'])

@section('content')
    <div class="container page-stack booking-flow-page">
        @include('partials.stepper', ['step' => $step, 'stepRoutes' => $stepRoutes])

        <div class="payment-layout-grid">
            <section class="panel payment-main-card">
                <div class="panel-heading payment-heading">
                    <div>
                        <span class="eyebrow">Pembayaran QRIS</span>
                        <h1>Selesaikan Pembayaran</h1>
                        <p>Klik tombol di bawah untuk membuka halaman QRIS Duitku dan selesaikan pembayaran Anda.</p>
                    </div>
                    <span class="timer-pill">14:59</span>
                </div>
                <div class="payment-instruction-grid">
                    <div class="payment-qris-card">
                        <div class="payment-qris-head">
                            <span class="detail-pill">QRIS</span>
                            <strong>Bayar dengan scan QR</strong>
                        </div>
                        <div class="qris-code qris-code-light" aria-hidden="true"></div>
                        <p>Dukung semua aplikasi pembayaran digital seperti GoPay, OVO, DANA, dan ShopeePay.</p>
                        <div class="payment-channel-note">
                            <span>Metode</span>
                            <strong>QRIS via Duitku Sandbox</strong>
                        </div>
                    </div>
                    <div class="payment-status-card">
                        <div class="payment-status-head">
                            <strong>Status Pembayaran</strong>
                            <span class="status-chip status-chip-warning">Belum Dibayar</span>
                        </div>
                        <p class="payment-status-text">Setelah tombol ditekan, Anda akan diarahkan ke halaman Duitku untuk menampilkan QRIS dan menyelesaikan transaksi.</p>
                        <ol class="payment-steps">
                            <li>Tekan tombol untuk membuat transaksi QRIS.</li>
                            <li>Anda akan diarahkan ke halaman Duitku.</li>
                            <li>Scan kode QRIS dari aplikasi pembayaran pilihan Anda.</li>
                            <li>Setelah berhasil, status reservasi akan diperbarui otomatis.</li>
                        </ol>
                    </div>
                </div>
                <div class="split-actions split-actions-footer">
                    <form method="POST" action="{{ route('booking.payment.confirm') }}">
                        @csrf
                        <button class="btn btn-dark wide-btn" type="submit">Lanjut ke QRIS</button>
                    </form>
                    <a class="btn btn-outline" href="{{ route('booking.schedule') }}">Batalkan Pembayaran</a>
                </div>
            </section>

            <aside class="summary-card payment-summary-card">
                <span class="eyebrow">Ringkasan Reservasi</span>
                <h2>Ringkasan Reservasi</h2>
                <div class="summary-preview-card">
                    <div class="summary-thumb"></div>
                    <div>
                        <span>Layanan</span>
                        <strong>{{ $payment['reservation']['service'] }}</strong>
                        <p>{{ $payment['reservation']['duration'] }}</p>
                    </div>
                </div>
                <div class="summary-preview-card summary-preview-card-small">
                    <div class="summary-avatar capster-avatar--{{ $payment['reservation']['capster_slug'] }}"></div>
                    <div>
                        <span>Capster</span>
                        <strong>{{ $payment['reservation']['capster'] }}</strong>
                    </div>
                </div>
                <div class="detail-stack">
                    <div class="mini-row"><span>Tanggal</span><strong>{{ $payment['reservation']['date_label'] }}</strong></div>
                    <div class="mini-row"><span>Waktu</span><strong>{{ $payment['reservation']['time_label'] }}</strong></div>
                    <div class="mini-row"><span>Lokasi</span><strong>{{ $payment['reservation']['place'] }}</strong></div>
                </div>
                <div class="bill-stack">
                    <div class="mini-row"><span>Subtotal</span><strong>{{ $payment['reservation']['subtotal'] }}</strong></div>
                    <div class="mini-row"><span>Biaya Layanan</span><strong>{{ $payment['reservation']['fee'] }}</strong></div>
                </div>
                <div class="mini-row total-row"><span>Total Bayar</span><strong>{{ $payment['reservation']['total'] }}</strong></div>
                <div class="summary-help-card">
                    <strong>Butuh bantuan?</strong>
                    <p>Hubungi customer service kami via WhatsApp jika pembayaran belum terdeteksi.</p>
                    <a href="tel:081803974879">0818-0397-4879</a>
                </div>
            </aside>
        </div>
    </div>
@endsection

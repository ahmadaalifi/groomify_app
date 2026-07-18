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
                        <p>Tekan tombol di bawah untuk lanjut ke halaman pembayaran dan selesaikan pembayaran QRIS Anda.</p>
                    </div>
                    <span class="timer-pill">14:59</span>
                </div>
                <div class="payment-instruction-grid">
                    <div class="payment-status-card">
                        <div class="payment-status-head">
                            <strong>Status Pembayaran</strong>
                            <span class="status-chip status-chip-warning">Belum Dibayar</span>
                        </div>
                        <p class="payment-status-text">Pembayaran belum dibuat di halaman ini. Setelah lanjut, Anda bisa langsung scan QRIS dan bayar.</p>
                        <ol class="payment-steps">
                            <li>Tekan tombol <strong>Lanjut ke Pembayaran QRIS</strong>.</li>
                            <li>Halaman pembayaran akan terbuka otomatis.</li>
                            <li>Scan QRIS yang muncul lalu selesaikan pembayaran.</li>
                            <li>Setelah sukses, status reservasi diperbarui otomatis di Groomify.</li>
                        </ol>
                        <div class="payment-inline-note">
                            <strong>Catatan</strong>
                            <p>Jika setelah membayar status belum berubah, tunggu beberapa detik lalu buka lagi detail reservasi Anda.</p>
                        </div>
                    </div>
                </div>
                <div class="split-actions split-actions-footer">
                    <form method="POST" action="{{ route('booking.payment.confirm') }}">
                        @csrf
                        <button class="btn btn-dark wide-btn" type="submit">Lanjut ke Pembayaran QRIS</button>
                    </form>
                    <a class="btn btn-outline" href="{{ route('booking.schedule') }}">Kembali ke Jadwal</a>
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

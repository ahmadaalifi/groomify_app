@extends('layouts.app', ['title' => 'Pembayaran · GROOMIFY'])

@section('content')
    <div class="container page-stack booking-flow-page">
        @include('partials.stepper', ['step' => $step, 'stepRoutes' => $stepRoutes])

        <a class="back-link back-link-strong" href="{{ route('history.index') }}">← Kembali ke Riwayat Reservasi</a>

        <div class="payment-layout-grid">
            <aside class="summary-card payment-summary-card">
                <span class="eyebrow">Ringkasan Reservasi</span>
                <h2>{{ $reservation->service->name }}</h2>
                <div class="payment-reference-box">
                    <span>No. Pesanan</span>
                    <strong>#{{ $reservation->booking_code }}</strong>
                    <span>Status</span>
                    <strong>{{ $reservation->status }}</strong>
                </div>
                @if ($reservation->payment_status === 'Menunggu' && $reservation->status === 'Menunggu Pembayaran')
                    <div class="countdown-card countdown-card-side">
                        <span class="countdown-label">Sisa Waktu Bayar</span>
                        <span class="timer-pill timer-pill-highlight timer-pill-large" data-countdown-seconds="{{ $reservation->payment_seconds_left }}">00:00</span>
                    </div>
                @endif
                <div class="summary-preview-card summary-preview-card-small">
                    <div class="summary-avatar capster-avatar--{{ $reservation->barber->slug }}"></div>
                    <div>
                        <span>Capster</span>
                        <strong>{{ $reservation->barber->name }}</strong>
                    </div>
                </div>
                <div class="detail-stack">
                    <div class="mini-row"><span>Tanggal</span><strong>{{ $reservation->reserved_at->translatedFormat('l, d F Y') }}</strong></div>
                    <div class="mini-row"><span>Waktu</span><strong>{{ $reservation->reserved_at->format('H:i') }} WIB</strong></div>
                    <div class="mini-row"><span>Durasi</span><strong>{{ $reservation->service->duration_minutes }} Menit</strong></div>
                    <div class="mini-row"><span>Lokasi</span><strong>Groomify Buah Batu</strong></div>
                </div>
                <div class="bill-stack">
                    <div class="mini-row"><span>Subtotal</span><strong>Rp {{ number_format($reservation->subtotal, 0, ',', '.') }}</strong></div>
                    <div class="mini-row"><span>Platform Fee ({{ $reservation->platform_fee_percent }}%)</span><strong>Rp {{ number_format($reservation->platform_fee_amount, 0, ',', '.') }}</strong></div>
                    <div class="mini-row"><span>Service Fee</span><strong>Rp {{ number_format($reservation->service_fee_amount, 0, ',', '.') }}</strong></div>
                </div>
                <div class="mini-row total-row"><span>Total Bayar</span><strong>Rp {{ number_format($reservation->total, 0, ',', '.') }}</strong></div>
                <div class="summary-help-card">
                    <strong>Butuh bantuan?</strong>
                    <p>Hubungi WhatsApp Groomify jika Anda butuh bantuan terkait pembayaran atau jadwal.</p>
                    <a class="whatsapp-inline-link" href="https://wa.me/6281803974879" target="_blank" rel="noreferrer">Chat WhatsApp</a>
                </div>
            </aside>

            <section class="panel payment-main-card">
                <div class="panel-heading payment-heading">
                    <div class="payment-heading-copy">
                        <span class="eyebrow">Pembayaran QRIS</span>
                        <h1>Selesaikan pembayaran reservasi Anda</h1>
                        @if ($reservation->payment_status === 'Lunas')
                            <p>Pembayaran sudah lunas. Reservasi Anda aktif dan siap menunggu jadwal layanan.</p>
                        @elseif ($reservation->status === 'Dibatalkan')
                            <p>Draft pembayaran ini sudah tidak aktif lagi. Anda bisa buat reservasi baru kapan saja.</p>
                        @else
                            <p>Pesanan sudah dibuat dengan nomor order aktif. Lanjutkan pembayaran sebelum waktu habis agar slot Anda tetap aman.</p>
                        @endif
                    </div>
                </div>

                <div class="payment-instruction-grid">
                    <div class="payment-status-card">
                        <div class="payment-status-head">
                            <strong>Status Pembayaran</strong>
                            <span @class([
                                'status-chip',
                                'status-chip-success' => $reservation->payment_status === 'Lunas',
                                'status-chip-danger' => in_array($reservation->payment_status, ['Kedaluwarsa', 'Dibatalkan'], true),
                                'status-chip-warning' => $reservation->payment_status === 'Menunggu',
                            ])>{{ $reservation->payment_status }}</span>
                        </div>

                        @if ($reservation->payment_status === 'Lunas')
                            <p class="payment-status-text">Pembayaran Anda sudah diterima. Simpan detail reservasi ini sampai waktu kunjungan tiba.</p>
                            <ol class="payment-steps">
                                <li>Datang sesuai jadwal yang sudah dipilih.</li>
                                <li>Tunjukkan kode booking saat tiba di lokasi.</li>
                                <li>Status reservasi akan selesai otomatis setelah waktu layanan lewat.</li>
                            </ol>
                        @elseif ($reservation->status === 'Dibatalkan')
                            <p class="payment-status-text">Draft ini tidak bisa dipakai lagi karena dibatalkan atau waktu pembayarannya habis.</p>
                            <ol class="payment-steps">
                                <li>Buat reservasi baru dari halaman booking.</li>
                                <li>Pilih jadwal yang masih tersedia.</li>
                                <li>Lanjutkan pembayaran QRIS pada draft baru.</li>
                            </ol>
                        @else
                            <p class="payment-status-text">Tekan tombol bayar, lalu scan QRIS di halaman payment gateway untuk menyelesaikan transaksi.</p>
                            <ol class="payment-steps">
                                <li>Tekan tombol <strong>Bayar dengan QRIS</strong>.</li>
                                <li>Halaman pembayaran QRIS akan terbuka otomatis.</li>
                                <li>Scan QRIS dan selesaikan pembayaran sesuai total tagihan.</li>
                                <li>Setelah berhasil, status reservasi akan berubah menjadi lunas.</li>
                            </ol>
                        @endif
                    </div>
                </div>

                <div class="split-actions split-actions-footer">
                    @if ($reservation->can_continue_payment)
                        <a class="btn btn-dark wide-btn btn-reserve-primary" href="{{ $reservation->payment_url ?: route('reservations.payment.confirm', $reservation) }}">Bayar dengan QRIS</a>
                        <form method="POST" action="{{ route('booking.payment.cancel.current') }}">
                            @csrf
                            <input type="hidden" name="reservation" value="{{ $reservation->id }}">
                            <button class="btn btn-outline" type="submit">Batalkan</button>
                        </form>
                    @elseif ($reservation->payment_status === 'Lunas')
                        <a class="btn btn-dark wide-btn btn-reserve-primary" href="{{ route('reservations.current') }}">Lihat Detail Reservasi</a>
                        <a class="btn btn-outline" href="{{ route('history.index') }}">Ke Riwayat</a>
                    @else
                        <a class="btn btn-dark wide-btn btn-reserve-primary" href="{{ route('booking.services') }}">Buat Reservasi Baru</a>
                        <a class="btn btn-outline" href="{{ route('history.index') }}">Ke Riwayat</a>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection

@extends('themes.dominance.layouts.app', ['title' => 'Riwayat Reservasi · Groomify Barbershop'])

@section('content')
    <div class="site-container history-page">
        <div class="page-heading">
            <h1>Riwayat Reservasi</h1>
            <p>Kelola sesi perawatan Anda yang lalu dan yang akan datang. Keahlian premium, setiap saat.</p>
        </div>

        @php
            $unpaidReservation = $history->first(fn ($item) => $item->payment_status === 'Menunggu' && ! in_array($item->status, ['Selesai', 'Dibatalkan'], true));
        @endphp

        @if ($unpaidReservation)
            @php
                $bannerSeconds = $unpaidReservation->created_at ? 600 - now()->diffInSeconds($unpaidReservation->created_at) : 0;
            @endphp
            @if ($bannerSeconds > 0)
                <div class="unpaid-warning-banner">
                    <div class="banner-content">
                        <span class="banner-icon">!</span>
                        <div>
                            <strong>Pembayaran Tertunda</strong>
                            <p>Anda memiliki reservasi yang belum dibayar. Harap selesaikan pembayaran sebelum batas waktu habis, atau reservasi akan dibatalkan otomatis.</p>
                        </div>
                    </div>
                    <div class="banner-actions">
                        <div class="payment-countdown" data-remaining-seconds="{{ $bannerSeconds }}">
                            Batas waktu: <span class="timer">--:--</span>
                        </div>
                        <a href="{{ route('booking.payment', ['reservation' => $unpaidReservation->id]) }}" class="btn btn-cream btn-small">Bayar Sekarang</a>
                        <form method="POST" action="{{ route('booking.payment.cancel.current') }}" onsubmit="return confirm('Yakin ingin membatalkan reservasi ini?')">
                            @csrf
                            <input type="hidden" name="reservation" value="{{ $unpaidReservation->id }}">
                            <button type="submit" class="btn btn-cancel-outline btn-small">Batalkan</button>
                        </form>
                    </div>
                </div>
            @endif
        @endif

        <section class="history-stats">
            <a href="{{ request('status') === 'aktif' ? route('history.index', request()->except('status')) : route('history.index', array_merge(request()->except(['status', 'page']), ['status' => 'aktif'])) }}" @class(['history-stat-card', 'is-selected' => request('status') === 'aktif'])>
                <span>Aktif</span>
                <strong>{{ str_pad((string) $stats['active'], 2, '0', STR_PAD_LEFT) }}</strong>
                <p>MENUNGGU / MENDATANG</p>
            </a>
            <a href="{{ request('status') === 'selesai' ? route('history.index', request()->except('status')) : route('history.index', array_merge(request()->except(['status', 'page']), ['status' => 'selesai'])) }}" @class(['history-stat-card', 'is-selected' => request('status') === 'selesai'])>
                <span>Selesai</span>
                <strong>{{ str_pad((string) $stats['done'], 2, '0', STR_PAD_LEFT) }}</strong>
                <p>SESI SELESAI</p>
            </a>
            <a href="{{ request('status') === 'batal' ? route('history.index', request()->except('status')) : route('history.index', array_merge(request()->except(['status', 'page']), ['status' => 'batal'])) }}" @class(['history-stat-card', 'is-selected' => request('status') === 'batal'])>
                <span>Batal</span>
                <strong>{{ str_pad((string) $stats['cancelled'], 2, '0', STR_PAD_LEFT) }}</strong>
                <p>RESERVASI DIBATALKAN</p>
            </a>
        </section>



        <section class="history-table-panel">
            @if ($history->isEmpty())
                <div class="history-empty-state">
                    <div class="empty-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                    </div>
                    @if (request('search') || request('barber_id') || request('status'))
                        <h2>Tidak ada reservasi yang cocok</h2>
                        <p>Coba sesuaikan kata kunci pencarian, ubah filter capster, atau nonaktifkan filter status aktif.</p>
                        <div class="empty-actions">
                            <a class="btn btn-cream" href="{{ route('history.index') }}">Bersihkan Filter</a>
                        </div>
                    @else
                        <h2>Belum ada reservasi</h2>
                        <p>Anda belum memesan sesi perawatan apapun di Groomify Barbershop.</p>
                        <div class="empty-actions">
                            <a class="btn btn-cream" href="{{ route('booking.services') }}">Reservasi Sekarang</a>
                        </div>
                    @endif
                </div>
            @else
                <div class="history-mobile-list" aria-label="Daftar riwayat reservasi">
                    @foreach ($history as $item)
                        <article class="history-mobile-card">
                            <div class="history-mobile-top">
                                <div>
                                    <strong>{{ $item->service->display_name }}</strong>
                                    <span>{{ $item->barber->detail_name }}</span>
                                </div>
                                <span @class([
                                    'history-status',
                                    'is-confirmed' => $item->status === 'Terkonfirmasi',
                                    'is-waiting' => $item->status === 'Menunggu Pembayaran' || $item->status === 'Menunggu',
                                    'is-done' => $item->status === 'Selesai',
                                    'is-cancelled' => $item->status === 'Dibatalkan',
                                ])>{{ $item->status === 'Menunggu Pembayaran' ? 'Menunggu' : $item->status }}</span>
                            </div>

                            <div class="history-mobile-meta">
                                <div>
                                    <span>Tanggal</span>
                                    <strong>{{ $item->reserved_at->translatedFormat('d M') }}</strong>
                                </div>
                                <div>
                                    <span>Jam</span>
                                    <strong>{{ $item->reserved_at->format('H:i') }}–{{ $item->ends_at->format('H:i') }}</strong>
                                </div>
                            </div>

                            @if ($item->payment_status === 'Menunggu' && ! in_array($item->status, ['Selesai', 'Dibatalkan'], true))
                                @php
                                    $secondsRemaining = $item->created_at ? 600 - now()->diffInSeconds($item->created_at) : 0;
                                @endphp
                                @if ($secondsRemaining > 0)
                                    <div class="history-mobile-countdown payment-countdown" data-remaining-seconds="{{ $secondsRemaining }}">
                                        <span>Sisa pembayaran</span>
                                        <strong class="timer">--:--</strong>
                                    </div>
                                @endif
                            @endif

                            <div class="history-mobile-actions">
                                <a class="btn btn-outline btn-table" href="{{ route('reservations.show', $item) }}">Detail</a>
                                @if ($item->payment_status === 'Menunggu' && ! in_array($item->status, ['Selesai', 'Dibatalkan'], true))
                                    <a class="btn btn-cream btn-table" href="{{ route('booking.payment', ['reservation' => $item->id]) }}">Bayar Sekarang</a>
                                    <form method="POST" action="{{ route('booking.payment.cancel.current') }}" onsubmit="return confirm('Yakin ingin membatalkan reservasi ini?')">
                                        @csrf
                                        <input type="hidden" name="reservation" value="{{ $item->id }}">
                                        <button type="submit" class="btn btn-cancel-outline btn-table">Batalkan</button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="table-wrap">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>NAMA LAYANAN</th>
                                <th>KAPSTER</th>
                                <th>TANGGAL &<br>WAKTU</th>
                                <th>STATUS</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($history as $item)
                                <tr>
                                    <td data-label="ID"><strong>#SB-{{ str_pad((string) (8700 + $item->id), 4, '0', STR_PAD_LEFT) }}</strong></td>
                                    <td data-label="Layanan">
                                        <div class="service-cell">
                                            <span><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><line x1="20" y1="4" x2="8.12" y2="15.88"/><line x1="14.47" y1="14.48" x2="20" y2="20"/><line x1="8.12" y1="8.12" x2="12" y2="12"/></svg></span>
                                            <div>
                                                <strong>{{ $item->service->display_name }}</strong>
                                                <p>{{ $item->service->duration_minutes }} mnt • {{ $item->service->description }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Capster">{{ $item->barber->detail_name }}</td>
                                    <td data-label="Waktu">
                                        <strong>{{ $item->reserved_at->translatedFormat('d M Y') }}</strong>
                                        <p>{{ $item->reserved_at->format('H:i') }} - {{ $item->ends_at->format('H:i') }} WIB</p>
                                    </td>
                                    <td data-label="Status">
                                        <span @class([
                                            'history-status',
                                            'is-confirmed' => $item->status === 'Terkonfirmasi',
                                            'is-waiting' => $item->status === 'Menunggu Pembayaran' || $item->status === 'Menunggu',
                                            'is-done' => $item->status === 'Selesai',
                                            'is-cancelled' => $item->status === 'Dibatalkan',
                                        ])>• {{ $item->status === 'Menunggu Pembayaran' ? 'Menunggu' : $item->status }}</span>

                                        @if ($item->payment_status === 'Menunggu' && ! in_array($item->status, ['Selesai', 'Dibatalkan'], true))
                                            @php
                                                $secondsRemaining = $item->created_at ? 600 - now()->diffInSeconds($item->created_at) : 0;
                                            @endphp
                                            @if ($secondsRemaining > 0)
                                                <div class="payment-countdown" data-remaining-seconds="{{ $secondsRemaining }}">
                                                    Sisa waktu: <span class="timer">--:--</span>
                                                </div>
                                            @endif
                                        @endif
                                    </td>
                                    <td data-label="Aksi">
                                        <div class="history-actions">
                                            <a class="btn btn-outline btn-table" href="{{ route('reservations.show', $item) }}">DETAIL</a>
                                            @if ($item->payment_status === 'Menunggu' && ! in_array($item->status, ['Selesai', 'Dibatalkan'], true))
                                    <a class="btn btn-cream btn-table" href="{{ route('booking.payment', ['reservation' => $item->id]) }}">BAYAR SEKARANG</a>
                                    <form method="POST" action="{{ route('booking.payment.cancel.current') }}" onsubmit="return confirm('Yakin ingin membatalkan reservasi ini?')" style="display:inline">
                                        @csrf
                                        <input type="hidden" name="reservation" value="{{ $item->id }}">
                                        <button type="submit" class="btn btn-cancel-outline btn-table">Batalkan</button>
                                    </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const timers = document.querySelectorAll('.payment-countdown');
            
            timers.forEach(function (timerEl) {
                let seconds = parseInt(timerEl.getAttribute('data-remaining-seconds'), 10);
                const timerSpan = timerEl.querySelector('.timer');
                
                function updateTimer() {
                    if (seconds <= 0) {
                        timerSpan.textContent = "Kedaluwarsa";
                        if (timerSpan.closest('.unpaid-warning-banner')) {
                            timerSpan.closest('.unpaid-warning-banner').style.display = 'none';
                        }
                        setTimeout(() => {
                            window.location.reload();
                        }, 1000);
                        return;
                    }
                    
                    const mins = Math.floor(seconds / 60);
                    const secs = seconds % 60;
                    timerSpan.textContent = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
                    seconds--;
                    setTimeout(updateTimer, 1000);
                }
                
                updateTimer();
            });
        });
    </script>
@endsection

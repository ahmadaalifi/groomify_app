@extends('themes.steadiness.layouts.app', ['title' => 'Riwayat Reservasi · GROOMIFY'])

@section('content')
    <div class="container page-stack history-page">
        <section class="history-banner">
            <div>
                <strong>Siap Atur Jadwal Berikutnya?</strong>
                <p>Pilih layanan dan capster favorit Anda untuk reservasi berikutnya dengan lebih cepat.</p>
            </div>
            <a class="btn btn-gold btn-reserve-primary" href="{{ route('booking.services') }}">Reservasi Sekarang</a>
        </section>

        <section class="page-intro">
            <a class="back-link back-link-strong" href="{{ route('home') }}">← Kembali ke Beranda</a>
            <h1>Riwayat Reservasi</h1>
            <p>Kelola dan tinjau kembali jadwal perawatan executive Anda.</p>
        </section>

        @php
            $activeReservationsCount = $history->filter(fn ($item) => ! in_array($item->status, ['Selesai', 'Dibatalkan'], true))->count();
            $completedReservationsCount = $history->where('status', 'Selesai')->count();
        @endphp

        <section class="stats-strip">
            <article class="stat-soft-card">
                <span>Total Kunjungan</span>
                <strong>{{ $historyStats['total_visits'] }}</strong>
            </article>
            <article class="stat-soft-card">
                <span>Reservasi Aktif</span>
                <strong>{{ $activeReservationsCount }}</strong>
            </article>
            <article class="stat-soft-card stat-soft-card-wide">
                <span>Reservasi Selesai</span>
                <strong>{{ $completedReservationsCount }}</strong>
            </article>
        </section>

        <section class="table-panel">
            @if ($history->isEmpty())
                <div class="history-empty-state">
                    <span class="eyebrow">Belum Ada Riwayat</span>
                    <h2>Reservasi pertama Anda belum dibuat.</h2>
                    <p>Pilih layanan dan jadwalkan kunjungan pertama Anda untuk mulai menikmati pengalaman Groomify.</p>
                    <a class="btn btn-dark" href="{{ route('booking.services') }}">Reservasi Baru</a>
                </div>
            @else
                <div class="table-panel-top">
                    <div class="filter-pills">
                        <span class="chip is-active">Semua</span>
                        <span class="chip">Selesai</span>
                        <span class="chip">Dibatalkan</span>
                    </div>
                    <label class="search-field search-field-light">
                        <span>⌕</span>
                        <input type="text" placeholder="Cari layanan atau capster...">
                    </label>
                </div>

                <div class="table-wrap">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal Reservasi</th>
                                <th>Jadwal Layanan</th>
                                <th>Capster</th>
                                <th>Layanan</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($history as $item)
                                @php
                                    $waitTimeText = $item->estimatedWaitTime();
                                    $showWaitTime = $item->isConfirmedOrPaid()
                                        && ! in_array($item->status, ['Selesai', 'Dibatalkan'], true)
                                        && $waitTimeText;
                                @endphp
                                <tr>
                                    <td>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</td>
                                    <td>{{ $item->created_at->translatedFormat('d M Y, H:i') }}</td>
                                    <td>{{ $item->reserved_at->translatedFormat('d M Y, H:i') }}</td>
                                    <td>
                                        <div class="table-capster">
                                            <span class="table-capster-avatar capster-avatar--{{ $item->barber->slug }}"></span>
                                            <span>{{ $item->barber->name }}</span>
                                        </div>
                                    </td>
                                    <td>{{ $item->service->name }}</td>
                                    <td>Rp {{ number_format($item->total, 0, ',', '.') }}</td>
                                    <td>
                                        <div class="status-meta-stack">
                                            <span @class([
                                                'status-chip',
                                                'status-chip-success' => $item->status === 'Selesai',
                                                'status-chip-danger' => $item->status === 'Dibatalkan',
                                                'status-chip-warning' => $item->status !== 'Selesai' && $item->status !== 'Dibatalkan',
                                            ])>{{ $item->status }}</span>
                                            @if ($item->payment_status === 'Menunggu' && $item->can_continue_payment)
                                                <div class="muted">Sisa bayar {{ gmdate('i:s', $item->payment_seconds_left) }}</div>
                                            @elseif ($showWaitTime)
                                                <div class="wait-time-chip wait-time-chip-inline" data-wait-container>
                                                    <span class="wait-time-label">Waktu Tunggu</span>
                                                    <strong class="wait-time-value" data-wait-countdown="{{ $item->reserved_at->timestamp }}" data-ends-timestamp="{{ $item->ends_at->timestamp }}">
                                                        {{ $waitTimeText }}
                                                    </strong>
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="history-action-cell">
                                        <div class="history-action-wrap">
                                            @if ($item->can_continue_payment)
                                                <a class="btn btn-dark btn-table" href="{{ route('booking.payment', ['reservation' => $item->id]) }}">Lanjut Bayar</a>
                                            @elseif ($item->can_review)
                                                <button class="btn btn-gold btn-table btn-rate" type="button" data-open-review-modal="review-modal-{{ $item->id }}">Beri Rating</button>
                                            @elseif ($item->review)
                                                <span class="rating-inline">★ {{ number_format($item->review->rating, 1) }}</span>
                                            @else
                                                <a class="btn btn-outline btn-table" href="{{ route('reservations.show', $item) }}">Lihat Detail</a>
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

        @foreach ($history as $item)
            @if ($item->can_review)
                @include('themes.steadiness.partials.review-modal', ['reservation' => $item])
            @endif
        @endforeach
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

@extends('layouts.app', ['title' => 'Riwayat Reservasi · GROOMIFY'])

@section('content')
    <div class="container page-stack history-page">
        <section class="history-banner">
            <div>
                <strong>Ingin Tampil Maksimal?</strong>
                <p>Dapatkan diskon 15% untuk reservasi Anda berikutnya dengan Capster favorit.</p>
            </div>
            <a class="btn btn-gold btn-reserve-primary" href="{{ route('booking.services') }}">Reservasi Sekarang</a>
        </section>

        <section class="page-intro">
            <a class="back-link back-link-strong" href="{{ route('home') }}">← Kembali ke Beranda</a>
            <h1>Riwayat Reservasi</h1>
            <p>Kelola dan tinjau kembali jadwal perawatan executive Anda.</p>
        </section>

        <section class="stats-strip">
            <article class="stat-soft-card">
                <span>Total Kunjungan</span>
                <strong>{{ $historyStats['total_visits'] }}</strong>
            </article>
            <article class="stat-soft-card">
                <span>Loyalty Points</span>
                <strong>{{ number_format($historyStats['points']) }}</strong>
            </article>
            <article class="stat-soft-card stat-soft-card-wide">
                <span>Status Member</span>
                <strong>{{ $historyStats['member_status'] }}</strong>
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
                                        <span @class([
                                            'status-chip',
                                            'status-chip-success' => $item->status === 'Selesai',
                                            'status-chip-danger' => $item->status === 'Dibatalkan',
                                            'status-chip-warning' => $item->status !== 'Selesai' && $item->status !== 'Dibatalkan',
                                        ])>{{ $item->status }}</span>
                                        @if ($item->payment_status === 'Menunggu' && $item->can_continue_payment)
                                            <div class="muted">Sisa bayar {{ gmdate('i:s', $item->payment_seconds_left) }}</div>
                                        @elseif ($item->payment_status === 'Lunas' && $item->status !== 'Selesai' && $item->service_seconds_left > 0)
                                            <div class="muted">Mulai dalam {{ floor($item->service_seconds_left / 3600) > 0 ? floor($item->service_seconds_left / 3600).' jam ' : '' }}{{ floor(($item->service_seconds_left % 3600) / 60) }} menit</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($item->can_continue_payment)
                                            <a class="btn btn-dark btn-table" href="{{ route('booking.payment', ['reservation' => $item->id]) }}">Lanjut Bayar</a>
                                        @elseif ($item->can_review)
                                            <a class="btn btn-gold btn-table btn-rate" href="{{ route('reservations.review.create', $item) }}">Beri Rating</a>
                                        @elseif ($item->review)
                                            <span class="rating-inline">★ {{ number_format($item->review->rating, 1) }}</span>
                                        @else
                                            <a class="btn btn-outline btn-table" href="{{ route('reservations.show', $item) }}">Lihat Detail</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection

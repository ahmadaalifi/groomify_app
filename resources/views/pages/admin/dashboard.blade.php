@extends('layouts.admin', ['title' => 'Dashboard Admin · Groomify', 'heading' => 'Dashboard'])

@section('content')
    <div class="page-stack admin-page-stack">
        <section class="admin-stats-grid">
            <article class="stat-soft-card">
                <span>Total Reservasi</span>
                <strong>{{ number_format($stats['total_reservations']) }}</strong>
            </article>
            <article class="stat-soft-card">
                <span>Menunggu Pembayaran</span>
                <strong>{{ number_format($stats['waiting_payment']) }}</strong>
            </article>
            <article class="stat-soft-card">
                <span>Selesai Hari Ini</span>
                <strong>{{ number_format($stats['completed_today']) }}</strong>
            </article>
            <article class="stat-soft-card">
                <span>Capster Aktif</span>
                <strong>{{ number_format($stats['active_barbers']) }}</strong>
            </article>
            <article class="stat-soft-card">
                <span>Layanan</span>
                <strong>{{ number_format($stats['services']) }}</strong>
            </article>
            <article class="stat-soft-card">
                <span>Total Ulasan</span>
                <strong>{{ number_format($stats['reviews']) }}</strong>
            </article>
        </section>

        <section class="table-panel">
            <div class="table-panel-top admin-table-toolbar">
                <div>
                    <h2>Reservasi Terbaru</h2>
                    <p class="muted">Reservasi yang baru bayar dalam 10 menit terakhir otomatis naik ke atas dan dihighlight.</p>
                </div>

                <form class="admin-search-form" method="GET" action="{{ route('admin.dashboard') }}">
                    <label class="search-field search-field-light">
                        <span>⌕</span>
                        <input name="search" type="text" value="{{ $search }}" placeholder="Cari pelanggan, layanan, capster, no HP, atau order ID...">
                    </label>
                </form>

                <div class="split-actions">
                    <a class="btn btn-outline" href="{{ route('admin.services.index') }}">Kelola Layanan</a>
                    <a class="btn btn-outline" href="{{ route('admin.barbers.index') }}">Kelola Capster</a>
                    <a class="btn btn-dark" href="{{ route('admin.reservations.index', ['search' => $search ?: null]) }}">Kelola Reservasi</a>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Pelanggan</th>
                            <th>Layanan</th>
                            <th>Capster</th>
                            <th>Jadwal</th>
                            <th>Dibuat</th>
                            <th>Pembayaran</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentReservations as $reservation)
                            <tr @class(['admin-fresh-row' => $reservation->is_fresh])>
                                <td>
                                    <strong>{{ $reservation->user->name }}</strong>
                                    <div class="muted">{{ $reservation->user->phone }}</div>
                                    @if ($reservation->is_fresh)
                                        <span class="fresh-badge">Baru Bayar</span>
                                    @endif
                                </td>
                                <td>{{ $reservation->service->name }}</td>
                                <td>{{ $reservation->barber->name }}</td>
                                <td>{{ $reservation->reserved_at->translatedFormat('d M Y, H:i') }}</td>
                                <td>{{ $reservation->created_at->translatedFormat('d M Y, H:i') }}</td>
                                <td>
                                    <strong>{{ $reservation->display_payment_status }}</strong>
                                    <div class="muted">{{ $reservation->payment_method }}</div>
                                </td>
                                <td>
                                    <span @class([
                                        'status-chip',
                                        'status-chip-success' => $reservation->status === 'Selesai',
                                        'status-chip-danger' => $reservation->status === 'Dibatalkan',
                                        'status-chip-warning' => $reservation->status !== 'Selesai' && $reservation->status !== 'Dibatalkan',
                                    ])>{{ $reservation->status }}</span>
                                </td>
                                <td>
                                    <div class="admin-action-stack">
                                        @if ($reservation->can_mark_arrived)
                                            <form class="admin-action-form" method="POST" action="{{ route('admin.reservations.status', $reservation) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="Terkonfirmasi">
                                                <button class="btn btn-outline btn-table" type="submit">Sudah Datang</button>
                                            </form>
                                        @endif

                                        @if ($reservation->can_mark_completed)
                                            <form class="admin-action-form" method="POST" action="{{ route('admin.reservations.status', $reservation) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="Selesai">
                                                <button class="btn btn-dark btn-table" type="submit">Tandai Selesai</button>
                                            </form>
                                        @endif

                                        <a class="btn btn-outline btn-table" href="{{ route('admin.reservations.show', $reservation) }}">Detail</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
                                    <div class="empty-copy">Belum ada reservasi yang cocok dengan pencarian ini.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection

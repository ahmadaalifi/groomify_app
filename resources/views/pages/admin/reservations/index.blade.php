@extends('layouts.admin', ['title' => 'Reservasi Admin · Groomify', 'heading' => 'Kelola Reservasi'])

@section('content')
    <div class="page-stack admin-page-stack">
        <section class="table-panel">
            <div class="table-panel-top admin-table-toolbar">
                <div class="filter-pills">
                    @foreach ($statusOptions as $value => $label)
                        <a @class(['chip', 'is-active' => $activeStatus === $value]) href="{{ route('admin.reservations.index', ['status' => $value, 'search' => $search ?: null]) }}">{{ $label }}</a>
                    @endforeach
                </div>

                <form class="admin-search-form" method="GET" action="{{ route('admin.reservations.index') }}">
                    <input type="hidden" name="status" value="{{ $activeStatus }}">
                    <label class="search-field search-field-light">
                        <span>⌕</span>
                        <input name="search" type="text" value="{{ $search }}" placeholder="Cari pelanggan, layanan, capster, atau order ID...">
                    </label>
                </form>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Pelanggan</th>
                            <th>Layanan</th>
                            <th>Capster</th>
                            <th>Jadwal</th>
                            <th>Pembayaran</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reservations as $reservation)
                            <tr @class(['admin-fresh-row' => $reservation->is_fresh])>
                                <td>
                                    <strong>#{{ $reservation->booking_code }}</strong>
                                    <div class="muted">{{ $reservation->created_at->translatedFormat('d M Y, H:i') }}</div>
                                    @if ($reservation->is_fresh)
                                        <span class="fresh-badge">Baru Bayar</span>
                                    @endif
                                    @if ($reservation->review)
                                        <span class="review-status-badge">Ulasan {{ number_format((float) $reservation->review->rating, 1) }}★</span>
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ $reservation->user->name }}</strong>
                                    <div class="muted">{{ $reservation->user->email }}</div>
                                    <div class="muted">{{ $reservation->user->phone }}</div>
                                </td>
                                <td>{{ $reservation->service->name }}</td>
                                <td>{{ $reservation->barber->name }}</td>
                                <td>{{ $reservation->reserved_at->translatedFormat('d M Y, H:i') }}</td>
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
                                        <a class="btn btn-outline btn-table" href="{{ route('admin.reservations.show', $reservation) }}">Detail</a>
                                        <form class="admin-status-form" method="POST" action="{{ route('admin.reservations.status', $reservation) }}">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status">
                                                <option value="Terkonfirmasi" @selected($reservation->status === 'Terkonfirmasi')>Terkonfirmasi</option>
                                                <option value="Selesai" @selected($reservation->status === 'Selesai')>Selesai</option>
                                                <option value="Dibatalkan" @selected($reservation->status === 'Dibatalkan')>Dibatalkan</option>
                                            </select>
                                            <button class="btn btn-dark" type="submit">Simpan</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
                                    <div class="empty-copy">Belum ada data reservasi yang cocok dengan filter ini.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($reservations->hasPages())
                <div class="admin-pagination">
                    @if ($reservations->onFirstPage())
                        <span class="btn btn-outline is-disabled">Sebelumnya</span>
                    @else
                        <a class="btn btn-outline" href="{{ $reservations->previousPageUrl() }}">Sebelumnya</a>
                    @endif

                    <span class="admin-pagination-meta">Halaman {{ $reservations->currentPage() }} dari {{ $reservations->lastPage() }}</span>

                    @if ($reservations->hasMorePages())
                        <a class="btn btn-outline" href="{{ $reservations->nextPageUrl() }}">Berikutnya</a>
                    @else
                        <span class="btn btn-outline is-disabled">Berikutnya</span>
                    @endif
                </div>
            @endif
        </section>
    </div>
@endsection

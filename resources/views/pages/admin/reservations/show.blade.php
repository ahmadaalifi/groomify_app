@extends('layouts.admin', ['title' => 'Detail Reservasi Admin · Groomify', 'heading' => 'Detail Reservasi'])

@section('content')
    <div class="page-stack admin-page-stack">
        <a class="back-link" href="{{ route('admin.reservations.index') }}">← Kembali ke daftar reservasi</a>

        <div class="reservation-detail-grid">
            <section class="panel panel-light reservation-main-card">
                <div class="reservation-identity">
                    <div class="reservation-photo capster-photo--{{ $reservation->barber->slug }}"></div>
                    <div class="reservation-copy">
                        <span class="eyebrow">Order #{{ $reservation->booking_code }}</span>
                        <h2>{{ $reservation->service->name }}</h2>
                        <p>Pelanggan: <strong>{{ $reservation->user->name }}</strong></p>
                        <p>Capster: <strong>{{ $reservation->barber->name }}</strong></p>
                    </div>
                    <span @class([
                        'status-chip',
                        'status-chip-success' => $reservation->status === 'Selesai',
                        'status-chip-danger' => $reservation->status === 'Dibatalkan',
                        'status-chip-warning' => $reservation->status !== 'Selesai' && $reservation->status !== 'Dibatalkan',
                    ])>{{ $reservation->status }}</span>
                </div>

                <div class="reservation-meta-grid">
                    <div>
                        <span>Tanggal</span>
                        <strong>{{ $reservation->reserved_at->translatedFormat('d M Y') }}</strong>
                    </div>
                    <div>
                        <span>Waktu</span>
                        <strong>{{ $reservation->reserved_at->format('H:i') }} - {{ $reservation->ends_at->format('H:i') }}</strong>
                    </div>
                    <div>
                        <span>Email Pelanggan</span>
                        <strong>{{ $reservation->user->email }}</strong>
                    </div>
                    <div>
                        <span>No. HP</span>
                        <strong>{{ $reservation->user->phone }}</strong>
                    </div>
                </div>

                <div class="reservation-location-card">
                    <span>Catatan Reservasi</span>
                    <p class="reservation-location">{{ $reservation->note ?: 'Tidak ada catatan tambahan.' }}</p>
                </div>

                <section class="service-detail-list">
                    <h3>Detail Pembayaran</h3>
                    <div class="service-detail-grid">
                        <div class="service-detail-item">
                            <strong>Metode</strong>
                            <span>{{ $reservation->payment_method }}</span>
                        </div>
                        <div class="service-detail-item">
                            <strong>Status Bayar</strong>
                            <span>{{ $reservation->display_payment_status }}</span>
                        </div>
                        <div class="service-detail-item">
                            <strong>Referensi</strong>
                            <span>{{ $reservation->payment_reference ?: '-' }}</span>
                        </div>
                        <div class="service-detail-item">
                            <strong>Dibayar Pada</strong>
                            <span>{{ $reservation->paid_at?->translatedFormat('d M Y, H:i') ?: '-' }}</span>
                        </div>
                    </div>
                </section>

                @if ($reservation->review)
                    <section class="service-detail-list">
                        <h3>Ulasan Customer</h3>
                        <div class="reservation-location-card">
                            <span>Rating {{ number_format($reservation->review->rating, 1) }}/5</span>
                            <p class="reservation-location">
                                @if ($reservation->review->title)
                                    <strong>{{ $reservation->review->title }}</strong><br>
                                @endif
                                {{ $reservation->review->comment }}
                            </p>
                        </div>
                    </section>
                @endif
            </section>

            <aside class="summary-card summary-card-payment">
                <h2>Aksi Admin</h2>
                @if ($reservation->can_mark_arrived || $reservation->can_mark_completed)
                    <div class="admin-quick-actions-card">
                        <span class="service-subtitle">Aksi Cepat</span>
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
                        </div>
                    </div>
                @endif

                <form class="form-grid" method="POST" action="{{ route('admin.reservations.status', $reservation) }}">
                    @csrf
                    @method('PATCH')
                    <label>
                        <span>Status Reservasi</span>
                        <select name="status">
                            <option value="Terkonfirmasi" @selected($reservation->status === 'Terkonfirmasi')>Terkonfirmasi</option>
                            <option value="Selesai" @selected($reservation->status === 'Selesai')>Selesai</option>
                            <option value="Dibatalkan" @selected($reservation->status === 'Dibatalkan')>Dibatalkan</option>
                        </select>
                    </label>
                    <button class="btn btn-dark" type="submit">Simpan Status</button>
                </form>

                <div class="bill-stack">
                    <div class="mini-row"><span>Subtotal</span><strong>Rp {{ number_format($reservation->subtotal, 0, ',', '.') }}</strong></div>
                    <div class="mini-row"><span>Biaya Layanan</span><strong>Rp {{ number_format($reservation->fee, 0, ',', '.') }}</strong></div>
                    <div class="mini-row"><span>Total</span><strong>Rp {{ number_format($reservation->total, 0, ',', '.') }}</strong></div>
                </div>

                <a class="btn btn-outline" href="{{ route('admin.reservations.index') }}">Kembali ke Reservasi</a>
            </aside>
        </div>
    </div>
@endsection

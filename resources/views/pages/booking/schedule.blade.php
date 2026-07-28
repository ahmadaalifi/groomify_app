@extends('layouts.app', ['title' => 'Tanggal & Jam · GROOMIFY'])

@section('content')
    <div class="container page-stack booking-flow-page">
        @include('partials.stepper', ['step' => $step, 'stepRoutes' => $stepRoutes])

        <a class="back-link back-link-strong" href="{{ route('booking.capsters') }}">← Kembali ke Capster</a>

        <div class="booking-layout-grid">
            <aside class="summary-card summary-card-sticky">
                <h2>Ringkasan Reservasi</h2>
                <div class="summary-preview-card">
                    <div class="summary-thumb"></div>
                    <div>
                        <span>Layanan</span>
                        <strong>{{ $service->name }}</strong>
                        <p>{{ $service->display_price }} · {{ $service->duration_minutes }} Menit</p>
                    </div>
                </div>
                <div class="summary-preview-card summary-preview-card-small">
                    <div class="summary-avatar capster-avatar--{{ $capster->slug }}"></div>
                    <div>
                        <span>Capster</span>
                        <strong>{{ $capster->name }}</strong>
                        <p>{{ $capster->role }}</p>
                    </div>
                </div>
                <div class="summary-estimation">
                    <span>Durasi Estimasi</span>
                    <strong>{{ $service->duration_minutes }} Menit</strong>
                </div>
            </aside>

            <div class="panel booking-panel-main">
                <div class="panel-heading panel-heading-column">
                    <div>
                        <h1>Pilih Tanggal & Jam</h1>
                        <p>Sesuaikan jadwal Anda dengan ketersediaan capster pilihan Anda.</p>
                    </div>
                </div>

                <div class="two-panel-grid booking-schedule-grid">
                    <section class="booking-calendar" data-calendar data-month="{{ $calendar['month'] }}" data-year="{{ $calendar['year'] }}" data-selected-day="{{ $calendar['selectedDay'] }}" data-selected-date="{{ $calendar['selectedDate'] }}" data-min-date="{{ $calendar['minDate'] }}">
                        <div class="calendar-head">
                            <div>
                                <strong data-calendar-label>Oktober 2026</strong>
                            </div>
                            <div class="calendar-nav">
                                <button type="button" data-calendar-prev aria-label="Previous month">‹</button>
                                <button type="button" data-calendar-next aria-label="Next month">›</button>
                            </div>
                        </div>
                        <div class="calendar-grid labels">
                            @foreach (['M', 'S', 'S', 'R', 'K', 'J', 'S'] as $day)
                                <span>{{ $day }}</span>
                            @endforeach
                        </div>
                        <div class="calendar-grid" data-calendar-grid></div>
                    </section>

                    <section class="booking-slots" data-slot-picker>
                        <div class="slot-group">
                            <span class="slot-group-label">Pilih Slot Waktu</span>
                            <div class="slot-grid slot-grid-wide">
                                @foreach ($slots as $slot)
                                    <button type="button" data-slot="{{ $slot }}" @class(['slot-pill', 'is-selected' => $slot === $selectedTime, 'is-disabled' => $slot === '12:00 PM'])>
                                        {{ $slot }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </section>
                </div>

                <form method="POST" action="{{ route('booking.schedule.store') }}" data-booking-summary>
                    @csrf
                    <input type="hidden" name="date" value="{{ $calendar['selectedDate'] }}">
                    <input type="hidden" name="time" value="{{ $selectedTime }}">
                    <div class="booking-summary-inline">
                        <div>
                            <span>Tanggal</span>
                            <strong data-summary-date>{{ $calendar['selectedDateLabel'] }}</strong>
                        </div>
                        <div>
                            <span>Jam</span>
                            <strong data-summary-time>11:00 AM WIB</strong>
                        </div>
                    </div>
                    <div class="split-actions split-actions-footer">
                        <a class="btn btn-outline" href="{{ route('booking.capsters') }}">Kembali</a>
                        <button class="btn btn-dark" type="submit">Lanjut ke Pembayaran</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

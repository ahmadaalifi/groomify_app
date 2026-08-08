@extends('themes.dominance.layouts.app', ['title' => 'Reservasi · Groomify Barbershop'])

@section('content')
    <form class="site-container reservation-page" method="POST" action="{{ route('booking.reserve') }}" data-reservation-form>
        @csrf
        <input type="hidden" name="date" value="{{ session()->has('booking.date') ? $selectedDate->toDateString() : '' }}">
        <input type="hidden" name="time" value="{{ $selectedTime ?: '' }}">

        <div class="reservation-head">
            <h1>Reservasi</h1>
            <p>Pilih layanan, capster, dan waktu kedatangan.</p>
        </div>

        @if ($errors->any())
            <div class="booking-alert">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="reservation-layout">
            <div class="reservation-flow">
                <section class="reservation-section">
                    <div class="step-heading">
                        <span>1</span>
                        <h2>PILIH LAYANAN</h2>
                    </div>

                    <div class="booking-service-grid">
                        @foreach ($services as $service)
                            <label @class(['booking-service-option', 'is-selected' => $selectedService && $selectedService->id === $service->id])>
                                <input
                                    type="radio"
                                    name="service_id"
                                    value="{{ $service->id }}"
                                    data-booking-service
                                    data-service-name="{{ $service->display_name }}"
                                    data-service-price="{{ strtoupper($service->short_price) }}"
                                    data-service-duration="{{ $service->duration_minutes }}"
                                    @checked($selectedService && $selectedService->id === $service->id)
                                >
                                <span class="service-option-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><line x1="20" y1="4" x2="8.12" y2="15.88"/><line x1="14.47" y1="14.48" x2="20" y2="20"/><line x1="8.12" y1="8.12" x2="12" y2="12"/></svg>
                                </span>
                                <span class="service-option-copy">
                                    <strong>{{ $service->display_name }}</strong>
                                    <span>{{ $service->benefit }}</span>
                                </span>
                                <span class="service-option-meta">
                                    <small>{{ $service->display_duration }} mnt</small>
                                    <strong>{{ strtoupper($service->short_price) }}</strong>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </section>

                <section @class(['reservation-section', 'is-disabled' => !$selectedService])>
                    <div class="step-heading">
                        <span>2</span>
                        <h2>PILIH KAPSTER</h2>
                    </div>

                    <div class="booking-capster-grid">
                        @foreach ($capsters as $capster)
                            <label @class(['booking-capster-option', 'is-selected' => $selectedBarber && $selectedBarber->id === $capster->id, 'is-busy' => $capster->is_busy])>
                                <input
                                    type="radio"
                                    name="barber_id"
                                    value="{{ $capster->id }}"
                                    data-booking-barber
                                    data-barber-id="{{ $capster->id }}"
                                    data-barber-name="{{ $capster->display_name }}"
                                    @checked($selectedBarber && $selectedBarber->id === $capster->id)
                                >
                                <span class="booking-capster-photo capster-photo--{{ $capster->slug }}"></span>
                                <strong>{{ $capster->display_name }}</strong>
                                <div class="capster-rating-gmaps">
                                    <span class="star">★</span>
                                    <span class="rating-val">{{ number_format($capster->average_rating, 1) }}</span>
                                    <span class="review-count">({{ $capster->reviews_count }} ulasan)</span>
                                </div>
                                <div class="status-badge-container">
                                    <small data-barber-status class="status-badge {{ $capster->is_busy ? 'is-busy' : 'is-available' }}">{{ $capster->availability_label }}</small>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </section>

                <section @class(['reservation-section', 'is-disabled' => !$selectedService || !$selectedBarber])>
                    <div class="step-heading">
                        <span>3</span>
                        <h2>PILIH WAKTU</h2>
                    </div>

                    <div
                        class="booking-calendar-panel"
                        data-calendar
                        data-month="{{ $calendar['month'] }}"
                        data-year="{{ $calendar['year'] }}"
                        data-selected-day="{{ $calendar['selectedDay'] }}"
                        data-availability-url="{{ route('booking.availability') }}"
                        data-operating-hours='@json($operatingHours)'
                        data-availability='@json($availability)'
                    >
                        <div class="calendar-head">
                            <strong data-calendar-label>Juli 2026</strong>
                            <div class="calendar-nav">
                                <button type="button" data-calendar-prev aria-label="Bulan sebelumnya">‹</button>
                                <button type="button" data-calendar-next aria-label="Bulan berikutnya">›</button>
                            </div>
                        </div>
                        <div class="calendar-grid labels">
                            @foreach (['SEN', 'SEL', 'RAB', 'KAM', 'JUM', 'SAB', 'MIN'] as $day)
                                <span>{{ $day }}</span>
                            @endforeach
                        </div>
                        <div class="calendar-grid" data-calendar-grid></div>

                        <div class="slot-group">
                            <span class="slot-group-label">WAKTU TERSEDIA</span>
                            <div class="slot-grid">
                                @foreach ($slots as $slot)
                                    <button type="button" data-slot="{{ $slot }}" @class(['slot-pill', 'is-selected' => $slot === $selectedTime, 'is-disabled' => in_array($slot, $busySlots, true)]) @disabled(in_array($slot, $busySlots, true))>
                                        {{ $slot }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <aside class="booking-order-summary">
                <h2>Ringkasan</h2>
                <div class="order-rows">
                    <div class="order-row">
                        <span>LAYANAN</span>
                        <div class="service-row-content">
                            <strong data-order-service>{{ $selectedService?->display_name ?? '-' }}</strong>
                            <strong class="order-price" data-order-service-price>IDR {{ strtoupper($selectedService?->short_price ?? '-') }}</strong>
                        </div>
                    </div>
                    <div class="order-row">
                        <span>KAPSTER</span>
                        <strong data-order-barber>{{ $selectedBarber?->display_name ?? '-' }}</strong>
                    </div>
                    <div class="order-row">
                        <span>WAKTU & TANGGAL</span>
                        <strong class="datetime-row-content">
                            <span data-summary-date>{{ $selectedDate->translatedFormat('j M') }}</span>
                            <em>-</em>
                            <span data-summary-time>{{ $selectedTime ? $selectedTime : '–' }}</span>
                        </strong>
                    </div>
                </div>
                <div class="order-total">
                    <span>TOTAL</span>
                    <strong data-order-total>IDR {{ strtoupper($selectedService?->short_price ?? '-') }}</strong>
                </div>
                <button class="btn btn-cream order-submit" type="submit">Konfirmasi</button>
                <p>Dengan konfirmasi, Anda menyetujui ketentuan layanan.</p>
            </aside>
        </div>
    </form>
@endsection

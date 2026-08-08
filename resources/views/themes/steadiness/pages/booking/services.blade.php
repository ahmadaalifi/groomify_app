@extends('themes.steadiness.layouts.app', ['title' => 'Reservasi · GROOMIFY'])

@section('content')
    @php
        $autoScrollTarget = match (request('step')) {
            'capster' => 'step-capster',
            'jadwal' => 'step-jadwal',
            default => null,
        };
    @endphp

    <div class="container page-stack booking-flow-page booking-scroll-page" data-booking-progressive @if($autoScrollTarget) data-auto-scroll-target="{{ $autoScrollTarget }}" @endif>
        <div class="booking-stepper-sticky">
            @include('partials.stepper', ['step' => $step, 'stepRoutes' => $stepRoutes])
        </div>

        <section class="page-intro page-intro-centered">
            <a class="back-link back-link-strong" href="{{ route('home') }}">← Kembali ke Beranda</a>
            <h1>Atur reservasi Anda dalam 3 langkah</h1>
            <p>Pilih layanan, capster, lalu jadwalnya. Pembayaran QRIS ada di halaman berikutnya.</p>
        </section>

        <section class="booking-scroll-section" id="step-layanan">
            <div class="booking-scroll-head">
                <span class="step-pill">1</span>
                <div>
                    <h2>Pilih layanan</h2>
                    <p>Tentukan paket yang paling cocok untuk kebutuhan Anda.</p>
                </div>
            </div>

            <div class="stack-grid stack-grid-services">
                @foreach ($services as $service)
                    <article @class([
                        'service-card service-card-split service-card-scroll',
                        'is-selected' => $selectedService && $selectedService->is($service),
                    ])>
                        <div class="service-card-body service-card-body-lg">
                            <div class="service-card-title-row">
                                <h3>{{ $service->name }}</h3>
                                @if ($selectedService && $selectedService->is($service))
                                    <span class="selection-badge">Dipilih</span>
                                @elseif ($service->is_featured)
                                    <span class="service-tag">Best Choice</span>
                                @endif
                            </div>
                            <div class="service-price-line">
                                <strong>{{ $service->display_price }}</strong>
                                @if ($service->secondary_price)
                                    <span>/ {{ $service->secondary_price }}</span>
                                @endif
                            </div>
                            <p class="service-summary-line">{{ implode(' / ', $service->included_items) }}</p>
                            <div class="service-inline-features">
                                <span>{{ $service->duration_minutes }} Menit</span>
                                <span>{{ $service->is_featured ? 'Best Choice' : 'Paket Groomify' }}</span>
                            </div>
                        </div>
                        <div class="service-benefit-panel">
                            <span class="service-subtitle">What you got</span>
                            <p>{{ $service->benefit }}</p>
                            <form method="POST" action="{{ route('booking.services.select', $service) }}">
                                @csrf
                                <button class="btn {{ $selectedService && $selectedService->is($service) ? 'btn-gold' : 'btn-dark' }}" type="submit">
                                    {{ $selectedService && $selectedService->is($service) ? 'Layanan Terpilih' : 'Pilih Layanan Ini' }}
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="service-note-line">Catatan: Skin Fade / Long Trim +Rp10.000</div>
        </section>

        <section @class(['booking-scroll-section', 'is-disabled' => ! $selectedService]) id="step-capster">
            <div class="booking-scroll-head">
                <span class="step-pill">2</span>
                <div>
                    <h2>Pilih capster</h2>
                    <p>Pilih capster favorit Anda untuk menangani sesi grooming ini.</p>
                </div>
            </div>

            @if (! $selectedService)
                <div class="booking-empty-panel">
                    <strong>Belum ada layanan yang dipilih.</strong>
                    <p>Pilih salah satu layanan dulu agar proses reservasi bisa lanjut ke capster dan jadwal.</p>
                </div>
            @endif

            <div class="capster-grid-home booking-capster-grid">
                @foreach ($capsters as $capster)
                    <article @class([
                        'capster-showcase-card capster-showcase-card-booking',
                        'is-selected' => $selectedCapster && $selectedCapster->is($capster),
                    ])>
                        <div class="capster-showcase-photo capster-photo--{{ $capster->slug }}">
                            <span class="capster-badge">{{ $capster->headline }}</span>
                        </div>
                        <div class="capster-showcase-body">
                            <div class="capster-showcase-top">
                                <h3>{{ $capster->name }}</h3>
                                <span class="capster-rating">★ {{ number_format($capster->average_rating, 1) }}</span>
                            </div>
                            <p class="capster-role-line">{{ $capster->role }}</p>
                            <p class="capster-specialty-copy">Fokus pada {{ strtolower($capster->specialty) }}.</p>
                            <div class="capster-skill-list">
                                @foreach ($capster->works as $work)
                                    <span class="capster-skill-chip">{{ $work }}</span>
                                @endforeach
                            </div>
                            <p class="capster-exp">{{ $capster->experience_label }}</p>
                            <form method="POST" action="{{ route('booking.capsters.select', $capster) }}">
                                @csrf
                                <button class="btn {{ $selectedCapster && $selectedCapster->is($capster) ? 'btn-gold' : 'btn-dark' }}" type="submit" @disabled(! $selectedService)>
                                    {{ $selectedCapster && $selectedCapster->is($capster) ? 'Capster Terpilih' : 'Pilih Capster Ini' }}
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section @class(['booking-scroll-section', 'is-disabled' => ! $selectedService || ! $selectedCapster]) id="step-jadwal">
            <div class="booking-scroll-head">
                <span class="step-pill">3</span>
                <div>
                    <h2>Pilih tanggal & jam</h2>
                    <p>Setelah langkah ini selesai, draft reservasi dibuat dan Anda lanjut ke halaman pembayaran.</p>
                </div>
            </div>

            @if (! $selectedService || ! $selectedCapster || ! auth()->check())
                <div class="booking-empty-panel">
                    <strong>Lengkapi pilihan Anda untuk lanjut ke pembayaran.</strong>
                    <p>
                        @if (! $selectedService && ! $selectedCapster)
                            Pilih layanan dan capster dulu, lalu tentukan jadwal kunjungan Anda.
                        @elseif (! $selectedCapster)
                            Pilih capster dulu sebelum lanjut ke pembayaran.
                        @elseif (! auth()->check())
                            Masuk dulu agar pesanan bisa dibuat dan disimpan ke akun Anda.
                        @else
                            Pilih layanan dulu sebelum lanjut ke pembayaran.
                        @endif
                    </p>
                </div>
            @endif

            <div class="booking-layout-grid booking-layout-grid-full">
                <aside class="summary-card summary-card-sticky">
                    <h2>Ringkasan Pilihan</h2>
                    <div class="summary-preview-card">
                        <div class="summary-thumb"></div>
                        <div>
                            <span>Layanan</span>
                            <strong>{{ $selectedService?->name ?? 'Belum dipilih' }}</strong>
                            <p>
                                @if ($selectedService)
                                    {{ $selectedService->display_price }} · {{ $selectedService->duration_minutes }} Menit
                                @else
                                    Pilih salah satu layanan untuk melihat ringkasan lengkap.
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="summary-preview-card summary-preview-card-small">
                        <div @class(['summary-avatar', $selectedCapster ? 'capster-avatar--'.$selectedCapster->slug : null])></div>
                        <div>
                            <span>Capster</span>
                            <strong>{{ $selectedCapster?->name ?? 'Belum dipilih' }}</strong>
                            <p>{{ $selectedCapster?->role ?? 'Pilih capster favorit Anda.' }}</p>
                        </div>
                    </div>
                </aside>

                <div class="panel booking-panel-main">
                    <div class="two-panel-grid booking-schedule-grid">
                        <section class="booking-calendar" data-calendar data-month="{{ $calendar['month'] }}" data-year="{{ $calendar['year'] }}" data-selected-day="{{ $calendar['selectedDay'] }}" data-selected-date="{{ $calendar['selectedDate'] }}" data-min-date="{{ $calendar['minDate'] }}" data-operating-hours='@json($calendar["operatingHours"])' data-all-slots='@json($calendar["allSlots"])' data-availability-url="{{ route('booking.availability') }}" data-availability='@json($availability)' data-selected-barber-id="{{ $selectedCapster?->id ?? '' }}" data-selected-service-duration="{{ $selectedService?->duration_minutes ?? 0 }}">
                            <div class="calendar-head">
                                <div>
                                    <strong data-calendar-label>{{ $calendar['selectedDateLabel'] }}</strong>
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
                                        @php
                                            $isDisabledSlot = in_array($slot, $busySlots, true);
                                        @endphp
                                        <button type="button" data-slot="{{ $slot }}" @class(['slot-pill', 'is-selected' => $selectedTime && $slot === $selectedTime && ! $isDisabledSlot, 'is-disabled' => $isDisabledSlot]) @disabled($isDisabledSlot)>
                                            {{ $slot }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </section>
                    </div>

                    @if (auth()->check())
                        <form method="POST" action="{{ route('booking.schedule.store') }}" data-booking-summary>
                            @csrf
                            <input type="hidden" name="date" value="{{ $calendar['selectedDate'] }}">
                            <input type="hidden" name="time" value="{{ $selectedTime ?? '' }}">
                            <input type="hidden" name="client_date" value="" data-client-date>
                            <div class="booking-summary-inline">
                                <div>
                                    <span>Tanggal</span>
                                    <strong data-summary-date>{{ $calendar['selectedDateLabel'] }}</strong>
                                </div>
                                <div>
                                    <span>Jam</span>
                                    <strong data-summary-time>{{ $selectedTime ? $selectedTime.' WIB' : 'Belum dipilih' }}</strong>
                                </div>
                            </div>
                            <div class="split-actions split-actions-footer">
                                <a class="btn btn-outline" href="{{ route('home') }}">Batalkan</a>
                                <button class="btn btn-dark" type="submit" @disabled(! $selectedService || ! $selectedCapster)>Buat Pesanan &amp; Bayar</button>
                            </div>
                        </form>
                    @else
                        <div class="booking-summary-inline booking-summary-inline-guest">
                            <div>
                                <span>Tanggal</span>
                                <strong data-summary-date>{{ $calendar['selectedDateLabel'] }}</strong>
                            </div>
                            <div>
                                <span>Jam</span>
                                <strong data-summary-time>{{ $selectedTime }} WIB</strong>
                            </div>
                        </div>
                        <div class="split-actions split-actions-footer">
                            <a class="btn btn-outline" href="{{ route('home') }}">Batalkan</a>
                            <a class="btn btn-dark" href="{{ route('login') }}">Masuk untuk Lanjut</a>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </div>
@endsection

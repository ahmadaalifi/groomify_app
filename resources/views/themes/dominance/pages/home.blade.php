@extends('themes.dominance.layouts.app', ['title' => 'Groomify Barbershop', 'footerTagline' => $footerTagline])

@section('content')
    <section class="home-hero" data-live-status-url="{{ route('live-status') }}">
        <div class="site-container home-hero-inner">
            <div class="home-hero-copy">
                <h1>GROOMIFY<br><span>BARBERSHOP</span></h1>
                <p>Grooming presisi untuk pria modern, nyaman, dan mudah dipesan.</p>
                <a class="btn btn-cream hero-cta" href="{{ route('booking.services') }}">Reservasi</a>
            </div>

            <div class="queue-panel" aria-live="polite">
                <div class="queue-panel-top">
                    <span>STATUS ANTREAN LANGSUNG</span>
                    <strong data-live-queue-status>● {{ $liveQueue['status_label'] }}</strong>
                </div>
                <div class="queue-grid">
                    <div>
                        <span>ESTIMASI TUNGGU</span>
                        <strong data-live-queue-wait>{{ $liveQueue['estimated_wait'] }}</strong>
                    </div>
                    <div>
                        <span>DALAM ANTREAN</span>
                        <strong data-live-queue-count>{{ $liveQueue['waiting_count'] }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="home-services" id="layanan">
        <div class="site-container">
            <div class="section-title-row">
                <div>
                    <h2>Layanan Premium</h2>
                    <p>Pilih paket grooming yang paling sesuai dengan jadwal dan kebutuhan Anda.</p>
                </div>
            </div>

            <div class="home-service-grid">
                @foreach ($services as $service)
                    @if ($service->slug === 'regular-service')
                        <article class="home-service-card home-service-card-large">
                            <div class="service-card-header">
                                <span class="service-mark">★</span>
                                <h3>{{ $service->display_name }}</h3>
                                <p>{{ $service->benefit }}</p>
                            </div>
                            <div class="service-card-visual">
                                <div class="service-card-deco">
                                    <svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <circle cx="30" cy="30" r="20" stroke="#b98b06" stroke-width="3"/>
                                        <circle cx="30" cy="90" r="20" stroke="#b98b06" stroke-width="3"/>
                                        <line x1="110" y1="10" x2="44" y2="76" stroke="#b98b06" stroke-width="3"/>
                                        <line x1="75" y1="75" x2="110" y2="110" stroke="#b98b06" stroke-width="3"/>
                                        <line x1="44" y1="44" x2="66" y2="66" stroke="#b98b06" stroke-width="3"/>
                                    </svg>
                                </div>
                            </div>
                            <div class="home-service-bottom">
                                <div class="service-bottom-info">
                                    <span>DURASI</span>
                                    <p>{{ $service->display_duration }} mnt</p>
                                </div>
                                <div class="service-bottom-info">
                                    <span>HARGA</span>
                                    <p>{{ strtoupper($service->short_price) }}</p>
                                </div>
                                <a class="btn btn-black btn-small" href="{{ route('booking.services', ['service_id' => $service->id]) }}">Reservasi</a>
                            </div>
                        </article>
                    @elseif ($service->slug === 'complete-grooming')
                        <article class="home-service-card home-service-card-dark">
                            <div class="service-dark-photo"></div>
                            <div>
                                <div class="service-dark-head">
                                    <h3>{{ $service->display_name }}</h3>
                                    <span>Lengkap</span>
                                </div>
                                <p>{{ $service->benefit }}</p>
                                <div class="service-dark-row">
                                    <strong>{{ strtoupper($service->short_price) }}</strong>
                                    <a class="btn btn-cream btn-small" href="{{ route('booking.services', ['service_id' => $service->id]) }}">Reservasi</a>
                                </div>
                            </div>
                        </article>
                    @else
                        <article class="home-service-card-small">
                            <span class="service-icon"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><line x1="20" y1="4" x2="8.12" y2="15.88"/><line x1="14.47" y1="14.48" x2="20" y2="20"/><line x1="8.12" y1="8.12" x2="12" y2="12"/></svg></span>
                            <h3>{{ $service->display_name }}</h3>
                            <p>{{ implode(' + ', $service->included_items) }}</p>
                            <strong>{{ strtoupper($service->short_price) }}</strong>
                            <a class="btn btn-outline btn-small" href="{{ route('booking.services', ['service_id' => $service->id]) }}">Pilih</a>
                        </article>
                    @endif
                @endforeach
            </div>
        </div>
    </section>

    <section class="home-capsters" id="capster">
        <div class="site-container">
            <div class="center-heading">
                <h2>Tim Capster</h2>
                <p>Lihat capster yang siap menerima reservasi hari ini.</p>
            </div>

            <div class="capster-show-grid">
                @foreach ($capsters->take(3) as $capster)
                    <article @class(['capster-tile', 'is-busy' => $capster->is_busy]) data-live-capster="{{ $capster->id }}">
                        <div class="capster-photo capster-photo--{{ $capster->slug }}">
                            <span @class(['availability-badge', 'is-muted' => $capster->is_busy]) data-live-capster-label>{{ $capster->availability_label }}</span>
                        </div>
                        <h3>{{ $capster->display_name }}</h3>
                        <div class="capster-rating-gmaps">
                            <span class="star">★</span>
                            <span class="rating-val">{{ number_format($capster->rating, 1) }}</span>
                            <span class="review-count">({{ $capster->reviews_count }} ulasan)</span>
                        </div>
                        <p data-live-capster-note>{{ $capster->availability_note }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="home-location">
        <div class="site-container location-grid">
            <div class="map-panel">
                <iframe src="https://maps.google.com/maps?q=Groomify%20Barbershop%20Permata%20Buah%20Batu%20Bandung&t=&z=17&ie=UTF8&iwloc=&output=embed" width="100%" height="430" style="border:0; width:100%; height:430px; display:block;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>

            <div @class(['location-copy', 'location-copy-dark' => auth()->check()])>

                <h2>Lokasi Groomify</h2>
                <p>Datang langsung atau hubungi kami untuk bantuan reservasi.</p>
                <div class="location-info-row">
                    <div class="info-card">
                        <span>KONTAK</span>
                        <strong>+62 818-0397-4879</strong>
                        <a href="https://api.whatsapp.com/send?phone=6281803974879&text=Halo,%20Groomify%20Barbershop!%20Saya%20mau%20tanya-tanya/order." class="btn-whatsapp" target="_blank" rel="noopener noreferrer">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.949h.004c4.368 0 7.927-3.559 7.931-7.928a7.86 7.86 0 0 0-2.328-5.595M7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.69-4.98c-.203-.1-.1.198-1.2.203.203-1.02.1-1.2.18-.08.09-.18.062-.368.18-.094-.19-.485-.999-.678-1.378-.41-.788-.3-.68-.015-.33.661-.782 1.661-1.485 2.242-1.485.409 0 .73.178.815.397.06.149.065.315.03.485-.06.355-.23.67-.47 1.01a7.4 7.4 0 0 1-.927 1.025c-.364.356-.669.663-1.034.966-.574.478-1.013.806-1.595.772-.25-.015-.494-.135-.634-.326-.14-.192-.158-.458-.1-.69.062-.25.266-.69.572-1.15l.006-.01c.101-.153.224-.343.33-.508.106-.165.214-.342.305-.513.06-.115.088-.236.08-.36a.6.6 0 0 0-.254-.426c-.196-.15-.487-.146-.694.02-.17.135-.342.33-.513.561-.261.353-.483.74-.658 1.152-.356.837-.417 1.742-.171 2.607.127.447.37.842.7 1.144a2.7 2.7 0 0 0 1.906.756c.725.01 1.422-.21 2.01-.624a12 12 0 0 0 1.76-1.625 10 10 0 0 0 1.347-2.18c.203-.41.3-.872.28-1.327-.015-.34-.146-.665-.37-.923a1 1 0 0 0-.74-.326c-.22 0-.43.08-.59.24-.16.16-.32.32-.48.48z"/></svg>
                            Hubungi WA
                        </a>
                    </div>
                    <div class="info-card">
                        <span>JAM OPERASIONAL</span>
                        <strong>
                            <em>Minggu :</em> 09.00 - 19.00<br>
                            <em>Senin - Sabtu :</em> 10.00 - 21.00
                        </strong>
                    </div>
                </div>
                <a class="btn btn-outline location-direction" href="https://www.google.com/maps/search/?api=1&query=Groomify+Barbershop+Permata+Buah+Batu+Bandung" target="_blank" rel="noreferrer">Arah Lokasi</a>
            </div>
        </div>
    </section>
@endsection

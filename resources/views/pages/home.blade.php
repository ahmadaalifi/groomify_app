@extends('layouts.app', ['title' => 'GROOMIFY', 'footerTagline' => $footerTagline])

@section('content')
    @php
        $includedDetails = [
            "groomy's cut" => 'Potongan rapi untuk tampilan harian.',
            'skin fade' => 'Samping tipis bertahap, lebih bersih.',
            'long trim' => 'Panjang tetap aman, ujung lebih rapi.',
            'haircut' => 'Potong rambut sesuai gaya Anda.',
            'face mask' => 'Wajah terasa lebih segar dan bersih.',
            'head massage' => 'Pijatan ringan untuk bantu relaks.',
            'australian shaving' => 'Cukuran halus dan lebih bersih.',
        ];
    @endphp

    <div class="home-theme-stack">
        <section class="theme-block theme-block--dominance">
            <div class="container page-stack page-stack-home dark-home">
                <section class="hero-section hero-dark">
                    <span class="eyebrow eyebrow-pill">◎ &nbsp; SENI PRESISI</span>
                    <h1 class="hero-title">Pesan <span>Capster</span> Favorit Anda Kapan Saja</h1>
                    <p class="hero-text">Rasakan puncak perawatan pria di mana keahlian teknis bertemu dengan relaksasi kelas atas. Potongan rambut presisi, disesuaikan dengan identitas unik Anda.</p>
                    <a class="btn btn-gold btn-cta" href="{{ route('booking.services') }}">Reservasi Sekarang</a>
                </section>
            </div>
        </section>

        <section class="theme-block theme-block--influence">
            <section class="home-hero">
                <div class="container influence-shell home-hero-inner">
                    <div class="home-hero-copy">
                        <h1>GROOMIFY<br><span>BARBERSHOP</span></h1>
                        <p>Grooming presisi untuk pria modern, nyaman, dan mudah dipesan.</p>
                        <a class="btn btn-gold hero-cta" href="{{ route('booking.services') }}">Reservasi</a>
                    </div>

                    <div class="queue-panel" aria-live="polite">
                        <div class="queue-panel-top">
                            <span>STATUS ANTREAN LANGSUNG</span>
                            <strong>● {{ $liveQueue['status_label'] }}</strong>
                        </div>
                        <div class="queue-grid">
                            <div>
                                <span>ESTIMASI TUNGGU</span>
                                <strong>{{ $liveQueue['estimated_wait'] }}</strong>
                            </div>
                            <div>
                                <span>DALAM ANTREAN</span>
                                <strong>{{ $liveQueue['waiting_count'] }}</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </section>

        <section class="theme-block theme-block--steadiness">
            <div class="container page-stack page-stack-home">
                <section class="hero-section hero-section-light">
                    <div class="hero-grid hero-grid-editorial">
                        <div class="hero-copy hero-copy-light">
                            <span class="eyebrow eyebrow-pill">Premium Barbershop</span>
                            <h1 class="hero-title">Tampil maksimal <span>setiap hari</span></h1>
                            <p class="hero-text">Pengalaman grooming modern untuk pria eksekutif yang mengutamakan presisi, gaya, dan kenyamanan eksklusif.</p>
                            <div class="hero-actions hero-actions-inline">
                                <div class="hero-primary-cta">
                                    <a class="btn btn-gold btn-cta btn-reserve-primary" href="{{ route('booking.services') }}">Reservasi Sekarang</a>
                                    <a class="hero-link-secondary" href="{{ route('booking.services') }}">Lihat Menu Layanan</a>
                                </div>
                            </div>
                        </div>
                        <div class="hero-visual-shell">
                            <div class="hero-editorial-photo"></div>
                            <div class="hero-floating-score">
                                <strong>{{ $reviewAverage }}/5</strong>
                                <span>Kepuasan Pelanggan</span>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="welcome-strip">
                    <div class="welcome-dark-card">
                        <span class="eyebrow">Selamat Datang</span>
                        <h2>Mulai perjalanan grooming Anda</h2>
                        <p>Kami memudahkan Anda untuk mendapatkan penampilan terbaik tanpa harus mengantre. Pilih waktu, pilih capster, dan nikmati layanannya.</p>
                        <div class="mini-avatars">
                            <span></span>
                            <span></span>
                            <span></span>
                            <strong>Pelanggan puas minggu ini</strong>
                        </div>
                    </div>
                    <div class="welcome-steps-card">
                        <div class="welcome-step">
                            <span class="step-bullet">1</span>
                            <div>
                                <strong>Pilih Layanan</strong>
                                <p>Pilih dari berbagai paket perawatan rambut dan wajah kami.</p>
                            </div>
                        </div>
                        <div class="welcome-step">
                            <span class="step-bullet">2</span>
                            <div>
                                <strong>Tentukan Jadwal</strong>
                                <p>Pilih hari dan jam yang sesuai dengan kesibukan Anda.</p>
                            </div>
                        </div>
                        <div class="welcome-step">
                            <span class="step-bullet">3</span>
                            <div>
                                <strong>Selesaikan Reservasi</strong>
                                <p>Konfirmasi jadwal lalu lanjut ke pembayaran QRIS tanpa alur yang ribet.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="info-strip">
                    <article class="info-card info-card-stacked">
                        <div class="info-card-list">
                            <div class="info-card-row">
                                <span class="service-subtitle">Alamat</span>
                                <div class="info-card-content">
                                    <strong>Groomify Buah Batu</strong>
                                    <p>Jl. Komp. Permata Buah Batu Ruko 1 No.1, Lengkong, Kec. Bojongsoang, Kabupaten Bandung, Jawa Barat 40287</p>
                                </div>
                            </div>
                            <div class="info-card-row info-card-row-contact">
                                <span class="service-subtitle">Telepon</span>
                                <div class="info-card-content">
                                    <strong><a href="tel:081803974879">0818-0397-4879</a></strong>
                                    <small>Hubungi kami untuk reservasi, konfirmasi jadwal, atau bantuan pembayaran.</small>
                                </div>
                                <a class="btn btn-whatsapp" href="https://wa.me/6281803974879" target="_blank" rel="noopener noreferrer">Chat WhatsApp</a>
                            </div>
                            <div class="info-card-row">
                                <span class="service-subtitle">Jam Buka</span>
                                <ul class="opening-hours">
                                    <li><span>Senin - Sabtu</span><strong>10.00 - 21.00</strong></li>
                                    <li><span>Minggu</span><strong>09.00 - 19.00</strong></li>
                                </ul>
                            </div>
                        </div>
                    </article>
                </section>
            </div>
        </section>

        <div id="layanan" class="theme-anchor"></div>

        <section class="theme-block theme-block--dominance">
            <div class="container page-stack page-stack-home dark-home">
                <section class="content-section">
                    <div class="section-heading">
                        <div>
                            <h2>Layanan Elite Grooming</h2>
                            <p>Pilihan perawatan terbaik untuk profesional modern.</p>
                        </div>
                    </div>
                    <div class="home-services-grid">
                        @foreach ($services as $service)
                            <article class="service-card home-service-card{{ $service->is_featured ? ' is-featured' : '' }}">
                                <div class="service-card-body">
                                    <span class="service-icon">{{ $loop->iteration === 1 ? '✂' : ($loop->iteration === 2 ? '☻' : '♧') }}</span>
                                    <h3>{{ $service->name }}</h3>
                                    <p>{{ $service->benefit }}</p>
                                    <div class="service-price-line">
                                        <strong>{{ $service->display_price }}</strong>
                                        <a class="service-add" href="{{ route('booking.services') }}">+</a>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            </div>
        </section>

        <section class="theme-block theme-block--influence">
            <section class="home-services">
                <div class="container influence-shell">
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
                                        <a class="btn btn-dark btn-small" href="{{ route('booking.services') }}">Reservasi</a>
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
                                            <a class="btn btn-gold btn-small" href="{{ route('booking.services') }}">Reservasi</a>
                                        </div>
                                    </div>
                                </article>
                            @else
                                <article class="home-service-card-small">
                                    <span class="service-icon service-icon-small">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="6" cy="6" r="3"/>
                                            <circle cx="6" cy="18" r="3"/>
                                            <line x1="20" y1="4" x2="8.12" y2="15.88"/>
                                            <line x1="14.47" y1="14.48" x2="20" y2="20"/>
                                            <line x1="8.12" y1="8.12" x2="12" y2="12"/>
                                        </svg>
                                    </span>
                                    <h3>{{ $service->display_name }}</h3>
                                    <p>{{ implode(' + ', $service->included_items) }}</p>
                                    <strong>{{ strtoupper($service->short_price) }}</strong>
                                    <a class="btn btn-outline btn-small" href="{{ route('booking.services') }}">Pilih</a>
                                </article>
                            @endif
                        @endforeach
                    </div>
                </div>
            </section>
        </section>

        <section class="theme-block theme-block--steadiness">
            <div class="container page-stack page-stack-home">
                <section class="content-section content-section-centered">
                    <div class="section-heading centered">
                        <div>
                            <h2>Eksperiens Perawatan Eksekutif</h2>
                            <p>Pilihlah dari rangkaian layanan premium kami yang dirancang untuk pria modern yang menghargai presisi dan kualitas terbaik.</p>
                        </div>
                    </div>
                    <div class="stack-grid stack-grid-services">
                        @foreach ($services as $service)
                            <article @class(['service-card service-card-split service-card-home', 'is-featured' => $service->is_featured])>
                                <div class="service-card-body service-card-body-lg">
                                    <div class="service-home-top">
                                        <h3>{{ $service->name }}</h3>
                                        @if ($service->is_featured)
                                            <span class="service-tag">Best Choice</span>
                                        @endif
                                    </div>
                                    <div class="service-price-line">
                                        <strong>{{ $service->display_price }}</strong>
                                        @if ($service->secondary_price)
                                            <span>/ {{ $service->secondary_price }}</span>
                                        @endif
                                    </div>
                                    <p class="service-home-copy">{{ $service->description }}</p>
                                    <div class="service-meta-pills">
                                        <span class="service-meta-pill">{{ $service->duration_minutes }} Menit</span>
                                        @if ($service->badge)
                                            <span class="service-meta-pill service-meta-pill-soft">{{ $service->badge }}</span>
                                        @endif
                                    </div>
                                    <span class="service-subtitle">{{ $service->eyebrow }}</span>
                                    <div class="service-inline-features">
                                        @foreach ($service->included_items as $item)
                                            <span>{{ $item }}</span>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="service-benefit-panel">
                                    <span class="service-subtitle">What you got</span>
                                    <p class="service-benefit-copy">{{ $service->benefit }}</p>
                                    <div class="service-package-list">
                                        @foreach ($service->included_items as $item)
                                            @php
                                                $detailKey = strtolower(str_replace('’', "'", $item));
                                            @endphp
                                            <article class="service-package-item">
                                                <strong>{{ $item }}</strong>
                                                <span>{{ $includedDetails[$detailKey] ?? 'Detail layanan akan dijelaskan saat sesi dimulai.' }}</span>
                                            </article>
                                        @endforeach
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                    <div class="service-note-line">Catatan: Skin Fade / Long Trim +Rp10.000</div>
                </section>
            </div>
        </section>

        <div id="capster" class="theme-anchor"></div>

        <section class="theme-block theme-block--dominance">
            <div class="container page-stack page-stack-home dark-home">
                <section class="content-section">
                    <div class="section-heading">
                        <div>
                            <h2>Capster Kami</h2>
                            <p>Presisi, gaya, dan seni dari tangan-tangan paling terampil di kota ini.</p>
                        </div>
                    </div>
                    <div class="capster-grid-home">
                        @foreach ($capsters as $capster)
                            <article class="capster-showcase-card">
                                <div class="capster-showcase-photo capster-photo--{{ $capster->slug }}"></div>
                                <div class="capster-showcase-body">
                                    <div class="capster-showcase-top">
                                        <h3>{{ $capster->name }}</h3>
                                        <span class="capster-rating">TERSEDIA</span>
                                    </div>
                                    <p class="capster-role-line">{{ $capster->role }}</p>
                                    <p class="capster-exp">★ {{ number_format($capster->average_rating, 1) }} ({{ $capster->reviews_count }} ulasan)</p>
                                    <a class="btn btn-outline" href="{{ route('booking.services') }}">Reservasi Sekarang</a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>

                <section class="why-section">
                    <div class="why-photo"></div>
                    <div>
                        <h2>Mengapa Pria Modern Memilih Groomify</h2>
                        <div class="why-points">
                            <p><strong>◉ &nbsp; Ketersediaan Real-Time</strong><br>Lihat jadwal aktual capster favorit Anda dan pesan dalam hitungan detik tanpa panggilan telepon.</p>
                            <p><strong>★ &nbsp; Master Bersertifikat</strong><br>Setiap capster menjalani pemeriksaan teknis yang ketat untuk memastikan kualitas premium yang konsisten.</p>
                            <p><strong>↻ &nbsp; Pengarsipan Gaya</strong><br>Kami menyimpan catatan dan foto preferensi Anda sehingga Anda mendapatkan potongan yang sempurna, setiap saat.</p>
                        </div>
                    </div>
                </section>
            </div>
        </section>

        <section class="theme-block theme-block--influence">
            <section class="home-capsters">
                <div class="container influence-shell">
                    <div class="center-heading">
                        <h2>Tim Capster</h2>
                        <p>Lihat capster yang siap menerima reservasi hari ini.</p>
                    </div>

                    <div class="capster-show-grid">
                        @foreach ($capsters->take(3) as $capster)
                            <article @class(['capster-tile', 'is-busy' => $capster->is_busy])>
                                <div class="capster-photo capster-photo--{{ $capster->slug }}">
                                    <span @class(['availability-badge', 'is-muted' => $capster->is_busy])>{{ $capster->availability_label }}</span>
                                </div>
                                <h3>{{ $capster->display_name }}</h3>
                                <div class="capster-rating-gmaps">
                                    <span class="star">★</span>
                                    <span class="rating-val">{{ number_format($capster->average_rating, 1) }}</span>
                                    <span class="review-count">({{ $capster->reviews_count }} ulasan)</span>
                                </div>
                                <p>{{ $capster->availability_note }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>

            <section class="home-location">
                <div class="container influence-shell location-grid">
                    <div class="map-panel">
                        <iframe src="https://maps.google.com/maps?q=Groomify%20Barbershop%20Permata%20Buah%20Batu%20Bandung&t=&z=17&ie=UTF8&iwloc=&output=embed" width="100%" height="430" style="border:0; width:100%; height:430px; display:block;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </div>

                    <div class="location-copy">
                        <h2>Lokasi Groomify</h2>
                        <p>Datang langsung atau hubungi kami untuk bantuan reservasi.</p>
                        <div class="location-info-row">
                            <div class="info-card">
                                <span>KONTAK</span>
                                <strong>+62 818-0397-4879</strong>
                                <a href="https://api.whatsapp.com/send?phone=6281803974879&text=Halo,%20Groomify%20Barbershop!%20Saya%20mau%20tanya-tanya/order." class="btn-whatsapp" target="_blank" rel="noopener noreferrer">Hubungi WA</a>
                            </div>
                            <div class="info-card">
                                <span>JAM OPERASIONAL</span>
                                <strong><em>Minggu :</em> 09.00 - 19.00<br><em>Senin - Sabtu :</em> 10.00 - 21.00</strong>
                            </div>
                        </div>
                        <a class="btn btn-outline location-direction" href="https://www.google.com/maps/search/?api=1&query=Groomify+Barbershop+Permata+Buah+Batu+Bandung" target="_blank" rel="noreferrer">Arah Lokasi</a>
                    </div>
                </div>
            </section>
        </section>

        <section class="theme-block theme-block--steadiness">
            <div class="container page-stack page-stack-home">
                <section class="content-section content-section-centered">
                    <div class="section-heading centered">
                        <div>
                            <h2>Pilih Capster Andalan Anda</h2>
                            <p>Setiap capster kami adalah profesional terpilih dengan keahlian khusus untuk memastikan gaya Anda tetap tajam dan berkelas.</p>
                        </div>
                    </div>
                    <div class="capster-grid-home">
                        @foreach ($capsters as $capster)
                            <article class="capster-showcase-card">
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
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>

                <section class="content-section content-section-centered">
                    <div class="section-heading centered">
                        <div>
                            <span class="eyebrow">Ulasan Customer</span>
                            <h2>Pengalaman yang dibagikan pelanggan.</h2>
                        </div>
                    </div>
                    <div class="review-grid">
                        @foreach ($featuredReviews as $review)
                            <article class="panel review-card">
                                <div class="review-head">
                                    <div>
                                        <strong>{{ $review->user->name }}</strong>
                                        <p>{{ $review->service->name }} · {{ $review->barber->name }}</p>
                                    </div>
                                    <span class="detail-pill">★ {{ number_format($review->rating, 1) }}</span>
                                </div>
                                @if ($review->title)
                                    <h3>{{ $review->title }}</h3>
                                @endif
                                <p>{{ $review->comment }}</p>
                            </article>
                        @endforeach
                    </div>
                </section>

                <section class="cta-banner cta-banner-dark">
                    <div class="cta-banner-inner centered">
                        <div>
                            <h2>Siap untuk tampil berbeda?</h2>
                            <p>Reservasi sekarang dan amankan slot waktu Anda. Kami menanti kehadiran Anda di Groomify.</p>
                        </div>
                        <a class="btn btn-gold btn-cta btn-reserve-primary btn-reserve-hero" href="{{ route('booking.services') }}">Reservasi Sekarang</a>
                    </div>
                </section>
            </div>
        </section>
    </div>
@endsection

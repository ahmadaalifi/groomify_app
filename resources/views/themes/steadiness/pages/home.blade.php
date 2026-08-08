@extends('themes.steadiness.layouts.app', ['title' => 'GROOMIFY', 'footerTagline' => $footerTagline])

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
    <div class="container page-stack page-stack-home">
        <section class="hero-section hero-section-light">
            <div class="hero-grid hero-grid-editorial">
                <div class="hero-copy hero-copy-light">
                    <span class="eyebrow eyebrow-pill">Premium Barbershop</span>
                    <h1 class="hero-title">Tampil maksimal <span>setiap hari</span></h1>
                    <p class="hero-text">Pengalaman grooming modern untuk pria eksekutif yang mengutamakan presisi, gaya, dan kenyamanan eksklusif.</p>
                    <div class="hero-actions hero-actions-inline">
                        <a class="btn btn-gold btn-cta btn-reserve-primary" href="{{ route('booking.services') }}">Reservasi Sekarang</a>
                        <a class="hero-link-secondary" href="{{ route('booking.services') }}">Lihat Menu Layanan</a>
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
                        <strong>Konfirmasi Capster</strong>
                        <p>Pilih ahli potong favorit Anda untuk hasil maksimal.</p>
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

        <section class="content-section content-section-centered" id="layanan">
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

        <section class="content-section content-section-centered" id="capster">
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
                <a class="btn btn-gold btn-cta btn-reserve-primary" href="{{ route('booking.services') }}">Booking Sekarang</a>
            </div>
        </section>
    </div>
    <button class="scroll-top-button" type="button" data-scroll-top aria-label="Kembali ke atas">↑</button>
    <script>
        (() => {
            const button = document.querySelector('[data-scroll-top]');
            if (!button) return;

            const syncVisibility = () => {
                button.classList.toggle('is-visible', window.scrollY > 360);
            };

            button.addEventListener('click', () => {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });

            window.addEventListener('scroll', syncVisibility, { passive: true });
            syncVisibility();
        })();
    </script>
@endsection

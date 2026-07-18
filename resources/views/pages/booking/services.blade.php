@extends('layouts.app', ['title' => 'Layanan · GROOMIFY'])

@section('content')
    <div class="container page-stack booking-flow-page">
        @include('partials.stepper', ['step' => $step, 'stepRoutes' => $stepRoutes])

        <section class="page-intro page-intro-centered">
            <h1>Pilih layanan terbaik untuk gaya Anda</h1>
            <p>Paket Groomify dirancang untuk hasil bersih, nyaman, dan terlihat premium sejak sesi pertama.</p>
        </section>

        <div class="stack-grid stack-grid-services">
            @foreach ($services as $service)
                <article @class(['service-card service-card-split', 'is-featured' => $service->is_featured])>
                    <div class="service-card-body service-card-body-lg">
                        @if ($service->is_featured)
                            <span class="service-tag">Best Choice</span>
                        @endif
                        <h3>{{ $service->name }}</h3>
                        <div class="service-price-line">
                            <strong>{{ $service->display_price }}</strong>
                            @if ($service->secondary_price)
                                <span>/ {{ $service->secondary_price }}</span>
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
                        <span class="service-subtitle">Manfaat:</span>
                        <p>{{ $service->benefit }}</p>
                        <form method="POST" action="{{ route('booking.services.select', $service) }}">
                            @csrf
                            <button class="btn {{ $service->is_featured ? 'btn-gold' : 'btn-dark' }}" type="submit">
                                {{ auth()->check() ? 'Pilih Layanan' : 'Masuk untuk Pilih' }}
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="service-note-line">Catatan: Skin Fade / Long Trim +Rp10.000</div>
    </div>
@endsection

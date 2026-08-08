@extends('layouts.app', ['title' => 'Capster · GROOMIFY'])

@section('content')
    <div class="container page-stack booking-flow-page">
        @include('partials.stepper', ['step' => $step, 'stepRoutes' => $stepRoutes])

        <section class="page-intro page-intro-centered">
            <a class="back-link back-link-strong" href="{{ route('booking.services') }}">← Kembali ke Layanan</a>
            <h1>Temui capster ahli kami</h1>
            <p>Seniman di balik setiap potongan rambut yang presisi dan menenangkan.</p>
        </section>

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
                        <form method="POST" action="{{ route('booking.capsters.select', $capster) }}">
                            @csrf
                            <button class="btn btn-dark" type="submit">{{ auth()->check() ? 'Pilih' : 'Masuk untuk Pilih' }}</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
@endsection

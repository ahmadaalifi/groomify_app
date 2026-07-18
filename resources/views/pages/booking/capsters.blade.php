@extends('layouts.app', ['title' => 'Capster · GROOMIFY'])

@section('content')
    <div class="container page-stack booking-flow-page">
        @include('partials.stepper', ['step' => $step, 'stepRoutes' => $stepRoutes])

        <section class="page-intro page-intro-centered">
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
                            <span class="capster-rating">★ {{ number_format($capster->rating, 1) }}</span>
                        </div>
                        <p class="capster-role-line">{{ strtoupper($capster->role) }}</p>
                        <p>{{ strtoupper($capster->specialty) }}</p>
                        <p class="capster-exp">{{ $capster->experience_label }}</p>
                        <div class="mini-gallery">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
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

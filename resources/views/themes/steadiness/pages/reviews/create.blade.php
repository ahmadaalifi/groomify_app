@extends('themes.steadiness.layouts.app', ['title' => 'Beri Review · GROOMIFY'])

@section('content')
    @php($existingReview = $reservation->review)
    <div class="container review-page">
        <section class="review-header">
            <h1>Bagaimana pengalaman Anda hari ini?</h1>
        </section>

        <form class="panel panel-light review-form-card" method="POST" action="{{ route('reservations.review.store', $reservation) }}">
            @csrf
            <div class="review-summary-chip review-summary-chip-card">
                <span class="summary-avatar capster-avatar--{{ $reservation->barber->slug }}"></span>
                <div>
                    <strong>{{ $reservation->barber->name }}</strong>
                    <p>{{ $reservation->service->name }} &middot; {{ $reservation->reserved_at->translatedFormat('d M Y') }}</p>
                </div>
            </div>

            <section class="review-form-section review-score-panel">
                <span class="service-subtitle">Beri Rating</span>
                <div class="review-stars" role="radiogroup" aria-label="Rating">
                    @for ($i = 5; $i >= 1; $i--)
                        <input id="rating-{{ $i }}" type="radio" name="rating" value="{{ $i }}" @checked((int) old('rating', $existingReview?->rating) === $i) @disabled($reviewSubmitted) required>
                        <label for="rating-{{ $i }}" title="{{ $i }} bintang">&#9733;</label>
                    @endfor
                </div>
                @error('rating')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </section>

            <section class="review-form-section">
                <h2>Apa yang paling Anda sukai dari {{ $reservation->barber->name }}?</h2>
                <div class="tag-list">
                    <span>Sangat Ramah</span>
                    <span>Sangat Detail</span>
                    <span>Tepat Waktu</span>
                    <span>Konsultasi Terbaik</span>
                    <span>Kebersihan Terjaga</span>
                </div>
            </section>

            <section class="review-form-section">
                <label class="review-comment-label review-comment-label-single">
                    <span>Ulasan Anda</span>
                    <textarea name="comment" rows="6" placeholder="Ceritakan pengalaman Anda..." @disabled($reviewSubmitted)>{{ old('comment', $existingReview?->comment) }}</textarea>
                    @error('comment')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>
            </section>

            @unless($reviewSubmitted)
                <div class="split-actions split-actions-footer">
                    <button class="btn btn-dark" type="submit">Kirim Ulasan</button>
                    <a class="btn btn-outline" href="{{ route('reservations.current') }}">Nanti Saja</a>
                </div>
            @endunless
        </form>

        @if ($reviewSubmitted)
            <div class="review-success-overlay">
                <div class="review-success-modal">
                    <div class="review-success-icon">✓</div>
                    <h2>Review Terkirim!</h2>
                    <p>Terimakasih atas kepercayaan Anda menggunakan layanan Groomify Barbershop.</p>
                    <a class="btn btn-outline" href="{{ route('reservations.current') }}">Tutup</a>
                </div>
            </div>
        @endif
    </div>
@endsection

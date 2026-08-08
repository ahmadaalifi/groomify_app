@php
    $modalId = 'review-modal-'.$reservation->id;
    $existingReview = $reservation->review;
    $shouldOpen = old('review_context') === $modalId;
@endphp

<div class="review-modal-overlay" data-review-modal="{{ $modalId }}" @if (! $shouldOpen) hidden @endif>
    <div class="review-modal-card panel panel-light" role="dialog" aria-modal="true" aria-labelledby="{{ $modalId }}-title">
        <button class="review-modal-close" type="button" aria-label="Tutup popup ulasan" data-close-review-modal>&times;</button>

        <div class="review-modal-header">
            <span class="service-subtitle">Beri Rating</span>
            <h2 id="{{ $modalId }}-title">Bagaimana pengalaman Anda hari ini?</h2>
            <p>Bagikan ulasan Anda untuk {{ $reservation->barber->name }} setelah layanan selesai.</p>
        </div>

        <form class="review-modal-form" method="POST" action="{{ route('reservations.review.store', $reservation) }}">
            @csrf
            <input type="hidden" name="review_context" value="{{ $modalId }}">
            <input type="hidden" name="redirect_to" value="{{ url()->current() }}">

            <div class="review-summary-chip review-summary-chip-card">
                <span class="summary-avatar capster-avatar--{{ $reservation->barber->slug }}"></span>
                <div>
                    <strong>{{ $reservation->barber->name }}</strong>
                    <p>{{ $reservation->service->name }} &middot; {{ $reservation->reserved_at->translatedFormat('d M Y') }}</p>
                </div>
            </div>

            <section class="review-form-section review-score-panel">
                <div class="review-stars" role="radiogroup" aria-label="Rating">
                    @for ($i = 5; $i >= 1; $i--)
                        <input id="{{ $modalId }}-rating-{{ $i }}" type="radio" name="rating" value="{{ $i }}" @checked((int) old('rating', $existingReview?->rating) === $i) required>
                        <label for="{{ $modalId }}-rating-{{ $i }}" title="{{ $i }} bintang">&#9733;</label>
                    @endfor
                </div>
                @if ($shouldOpen)
                    @error('rating')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                @endif
            </section>

            <section class="review-form-section">
                <h3>Apa yang paling Anda sukai dari {{ $reservation->barber->name }}?</h3>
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
                    <textarea name="comment" rows="6" placeholder="Ceritakan pengalaman Anda...">{{ old('comment', $existingReview?->comment) }}</textarea>
                    @if ($shouldOpen)
                        @error('comment')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    @endif
                </label>
            </section>

            <div class="split-actions split-actions-footer">
                <button class="btn btn-dark" type="submit">Kirim Ulasan</button>
                <button class="btn btn-outline" type="button" data-close-review-modal>Tutup</button>
            </div>
        </form>
    </div>
</div>

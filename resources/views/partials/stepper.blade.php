@php
    $labels = [
        1 => 'Pilih Layanan',
        2 => 'Pilih Capster',
        3 => 'Tanggal & Jam',
        4 => 'Pembayaran',
    ];
@endphp

<div class="stepper">
    @foreach ($labels as $index => $label)
        <a
            href="{{ $stepRoutes[$index] ?? '#' }}"
            @class([
                'step',
                'is-current' => $step === $index,
                'is-done' => $step > $index,
            ])>
            <span class="step-index">{{ $index }}</span>
            <span class="step-label">{{ $label }}</span>
        </a>
    @endforeach
</div>

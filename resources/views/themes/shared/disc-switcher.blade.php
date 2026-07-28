@php
    $currentTheme = session('disc_theme', 'steadiness');
    $redirectUri = request()->getRequestUri();
    $discThemes = [
        ['value' => 'dominance', 'short' => 'D', 'label' => 'Dominance'],
        ['value' => 'influence', 'short' => 'I', 'label' => 'Influence'],
        ['value' => 'steadiness', 'short' => 'S', 'label' => 'Steadiness'],
    ];
@endphp

<div class="disc-switcher" role="group" aria-label="Pilih tampilan DISC">
    @foreach ($discThemes as $theme)
        <a
            href="{{ route('theme.switch', ['theme' => $theme['value'], 'redirect' => $redirectUri]) }}"
            @class(['disc-theme-button', 'is-active' => $currentTheme === $theme['value']])
            aria-label="{{ $theme['label'] }}"
            aria-current="{{ $currentTheme === $theme['value'] ? 'true' : 'false' }}"
        >
            <span>{{ $theme['short'] }}</span>
        </a>
    @endforeach
</div>

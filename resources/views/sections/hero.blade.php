@php($bg = filled($data['background_image'] ?? null) ? Storage::disk('public')->url($data['background_image']) : null)
<section class="cms-hero" @if (filled($data['anchor'] ?? null)) id="{{ $data['anchor'] }}" @endif>
    @if ($bg)
        <div class="cms-hero-bg" style="background-image: url('{{ $bg }}')"></div>
    @endif
    <div class="cms-hero-content">
        @if (filled($data['eyebrow'] ?? null))
            <p class="cms-eyebrow">{{ $data['eyebrow'] }}</p>
        @endif
        <h1>
            {{ $data['heading'] ?? '' }}
            @if (filled($data['heading_emphasis'] ?? null))
                <br><em>{{ $data['heading_emphasis'] }}</em>
            @endif
        </h1>
        @if (filled($data['text'] ?? null))
            <p class="cms-hero-sub">{{ $data['text'] }}</p>
        @endif
        @include('sections.partials.button', ['class' => 'cms-btn'])
    </div>
</section>

@php($dark = ($data['style'] ?? 'dark') === 'dark')
<section @class(['cms-cta', 'is-dark' => $dark, 'is-light' => ! $dark]) @if (filled($data['anchor'] ?? null)) id="{{ $data['anchor'] }}" @endif{!! \App\Support\SectionSpacing::attribute($data) !!}>
    <div class="cms-cta-inner">
        <h2>{{ $data['heading'] ?? '' }}</h2>
        @if ($data['divider'] ?? $dark)
            <div class="cms-divider"></div>
        @endif
        <div class="cms-rich">{!! \App\Support\TiptapRenderer::toHtml($data['body'] ?? null) !!}</div>
        @if (filled($data['details'] ?? null))
            <div class="cms-cta-details">{!! \App\Support\TiptapRenderer::toHtml($data['details']) !!}</div>
        @endif
        @include('sections.partials.button', ['class' => $dark ? 'cms-btn' : 'cms-btn cms-btn-dark'])
    </div>
</section>

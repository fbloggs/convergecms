<section class="cms-text" @if (filled($data['anchor'] ?? null)) id="{{ $data['anchor'] }}" @endif{!! \App\Support\SectionSpacing::attribute($data) !!}>
    <div class="cms-text-inner">
        <h2>{{ $data['heading'] ?? '' }}</h2>
        @if ($data['divider'] ?? true)
            <div class="cms-divider"></div>
        @endif
        <div class="cms-rich">{!! \App\Support\TiptapRenderer::toHtml($data['body'] ?? null) !!}</div>
    </div>
</section>

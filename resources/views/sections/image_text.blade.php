@php($asset = is_numeric($data['image_id'] ?? null) ? \App\Models\MediaAsset::with('media')->find($data['image_id']) : null)
@php($img = $asset?->url())
<section class="cms-image-text" @if (filled($data['anchor'] ?? null)) id="{{ $data['anchor'] }}" @endif{!! \App\Support\SectionSpacing::attribute($data) !!}>
    <div @class(['cms-image-text-inner', 'is-image-right' => ($data['image_position'] ?? 'left') === 'right'])>
        <div class="cms-image-text-image">
            @if ($img)
                <img src="{{ $img }}" alt="{{ filled($data['image_alt'] ?? null) ? $data['image_alt'] : ($asset?->alt_text ?? '') }}" loading="lazy">
            @endif
        </div>
        <div class="cms-image-text-body">
            <h2>{{ $data['heading'] ?? '' }}</h2>
            <div class="cms-divider is-left"></div>
            <div class="cms-rich">{!! \App\Support\TiptapRenderer::toHtml($data['body'] ?? null) !!}</div>
            @if (filled($data['link_label'] ?? null) && filled($data['link_url'] ?? null))
                <a class="cms-text-link" href="{{ $data['link_url'] }}">{{ $data['link_label'] }} →</a>
            @endif
        </div>
    </div>
</section>

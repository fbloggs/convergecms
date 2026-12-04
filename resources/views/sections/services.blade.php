<section class="cms-services" @if (filled($data['anchor'] ?? null)) id="{{ $data['anchor'] }}" @endif{!! \App\Support\SectionSpacing::attribute($data) !!}>
    <div class="cms-services-inner">
        @if (filled($data['eyebrow'] ?? null))
            <p class="cms-eyebrow">{{ $data['eyebrow'] }}</p>
        @endif
        <h2>{{ $data['heading'] ?? '' }}</h2>
        <div class="cms-divider"></div>
        @if (filled($data['intro'] ?? null))
            <div class="cms-services-intro cms-rich">{!! \App\Support\TiptapRenderer::toHtml($data['intro']) !!}</div>
        @endif

        <div class="cms-services-grid">
            @foreach ($data['cards'] ?? [] as $card)
                <div class="cms-service-card">
                    @if (filled($card['icon'] ?? null))
                        <span class="cms-feature-icon" aria-hidden="true">{{ $card['icon'] }}</span>
                    @endif
                    <h3>{{ $card['title'] ?? '' }}</h3>
                    @if (! empty($card['details']))
                        <dl class="cms-service-meta">
                            @foreach ($card['details'] as $detail)
                                <dt>{{ $detail['label'] ?? '' }}</dt>
                                <dd>{!! nl2br(e($detail['value'] ?? '')) !!}</dd>
                            @endforeach
                        </dl>
                    @endif
                    @if (filled($card['button_label'] ?? null) && filled($card['button_url'] ?? null))
                        @php($external = str_starts_with($card['button_url'], 'http'))
                        <p class="cms-button-row">
                            <a class="cms-btn cms-btn-dark" href="{{ $card['button_url'] }}"
                               @if ($external) target="_blank" rel="noopener" @endif>{{ $card['button_label'] }}</a>
                        </p>
                    @endif
                    @if (filled($card['note'] ?? null))
                        <p class="cms-service-small">{{ $card['note'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>

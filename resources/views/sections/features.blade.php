<section class="cms-features" @if (filled($data['anchor'] ?? null)) id="{{ $data['anchor'] }}" @endif{!! \App\Support\SectionSpacing::attribute($data) !!}>
    @if (filled($data['heading'] ?? null))
        <h2 class="cms-features-heading">{{ $data['heading'] }}</h2>
    @endif
    <div class="cms-features-grid">
        @foreach ($data['items'] ?? [] as $item)
            <div class="cms-feature">
                @if (filled($item['icon'] ?? null))
                    <span class="cms-feature-icon" aria-hidden="true">{{ $item['icon'] }}</span>
                @endif
                <h3>{{ $item['title'] ?? '' }}</h3>
                @if (filled($item['text'] ?? null))
                    <p>{{ $item['text'] }}</p>
                @endif
            </div>
        @endforeach
    </div>
</section>

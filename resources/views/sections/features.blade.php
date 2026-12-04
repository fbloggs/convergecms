<section{!! \App\Support\SectionDesign::attributes($data, ['cms-features']) !!}>
    <div class="cms-features-inner cms-box">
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
    </div>
</section>

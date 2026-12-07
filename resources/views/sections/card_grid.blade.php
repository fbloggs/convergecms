@php($component = is_numeric($data['component_id'] ?? null) ? \App\Models\DesignComponent::find($data['component_id']) : null)
@php($columns = in_array((int) ($data['columns'] ?? 3), [1, 2, 3, 4], true) ? (int) ($data['columns'] ?? 3) : 3)
@if ($component)
<section{!! \App\Support\SectionDesign::attributes($data, ['cms-card-grid']) !!}>
    <div class="cms-card-grid-inner cms-box">
        @if (filled($data['heading'] ?? null) || filled($data['intro'] ?? null))
            <div class="cms-card-grid-head">
                @if (filled($data['heading'] ?? null))
                    <h2>{{ $data['heading'] }}</h2>
                    <div class="cms-divider"></div>
                @endif
                @if (filled($data['intro'] ?? null))
                    <div class="cms-rich">{!! \App\Support\TiptapRenderer::toHtml($data['intro']) !!}</div>
                @endif
            </div>
        @endif
        <div class="cms-cards is-cols-{{ $columns }}" style="--cms-card-columns: {{ $columns }}">
            @foreach ($data['cards'] ?? [] as $card)
                @include('cms-components.card', ['component' => $component, 'slots' => is_array($card['slots'] ?? null) ? $card['slots'] : []])
            @endforeach
        </div>
    </div>
</section>
@endif

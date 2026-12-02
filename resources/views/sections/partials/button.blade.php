@if (filled($data['button_label'] ?? null) && filled($data['button_url'] ?? null))
    <p class="cms-button-row"><a class="{{ $class }}" href="{{ $data['button_url'] }}">{{ $data['button_label'] }}</a></p>
@endif

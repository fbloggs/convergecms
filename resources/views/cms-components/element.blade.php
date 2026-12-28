{{-- One element of a component. Unknown types and empty content render nothing. --}}
@use('App\Support\ComponentDesign', 'CD')
@php
    $d = $element['data'];
    $type = $element['type'];
@endphp
@switch($type)
    @case('image')
        @php($img = CD::image($element, $slots))
        @if ($img || $preview)
            <div{!! CD::imageAttributes($d) !!}>
                <div class="cms-img-frame"{!! CD::imageFrameStyle($d) !!}>
                    @if ($img)
                        <img src="{{ $img['url'] }}" alt="{{ $img['alt'] }}" loading="lazy">
                    @else
                        <span class="cms-img-placeholder">Image</span>
                    @endif
                </div>
            </div>
        @endif
        @break

    @case('heading')
        @php($text = CD::value($element, $slots, 'text', $preview))
        @php($tag = in_array($d['level'] ?? 'h3', ['h2', 'h3', 'h4', 'p'], true) ? ($d['level'] ?? 'h3') : 'h3')
        @if (filled($text))
            <{{ $tag }}{!! CD::textAttributes('heading', $d) !!}>{{ $text }}</{{ $tag }}>
        @endif
        @break

    @case('text')
        @php($body = CD::value($element, $slots, 'body', $preview))
        {{-- The rich editor stores HTML or TipTap JSON; both are rendered and sanitized. --}}
        @php($html = (is_array($body) || is_string($body)) ? \App\Support\TiptapRenderer::toHtml($body) : '')
        @if ($html !== '')
            <div{!! CD::textAttributes('text', $d) !!}><div class="cms-rich">{!! $html !!}</div></div>
        @endif
        @break

    @case('button')
        @php($label = CD::value($element, $slots, 'label', $preview))
        @php($url = CD::safeUrl(CD::value($element, $slots, 'url')) ?? ($preview ? '#' : null))
        @if (filled($label) && $url)
            <p{!! CD::elementAttributes('button', $d, [($d['full_width'] ?? false) ? 'is-full' : null]) !!}>
                <a class="{{ CD::buttonClass($d) }}" href="{{ $url }}"
                   @if (str_starts_with($url, 'http')) target="_blank" rel="noopener" @endif>{{ $label }}@if (($d['style'] ?? '') === 'link') →@endif</a>
            </p>
        @endif
        @break

    @case('icon')
        @php($icon = CD::value($element, $slots, 'icon', $preview))
        @if (filled($icon))
            <span{!! CD::iconAttributes($d) !!} aria-hidden="true">{{ $icon }}</span>
        @endif
        @break

    @case('divider')
        <div{!! CD::dividerAttributes($d) !!}><span></span></div>
        @break

    @case('spacer')
        <div{!! CD::spacerAttributes($d) !!} aria-hidden="true"></div>
        @break

    @case('row')
        <div{!! CD::rowAttributes($d) !!}>
            @foreach ($d['children'] ?? [] as $child)
                @include('cms-components.element', ['element' => $child, 'slots' => $slots, 'preview' => $preview])
            @endforeach
        </div>
        @break
@endswitch

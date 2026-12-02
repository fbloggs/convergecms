@props(['item', 'depth' => 0])

<li class="relative {{ $depth === 0 ? 'group' : '' }}">
    <a
        href="{{ $item->resolvedUrl() }}"
        target="{{ $item->target }}"
        @class([
            'block px-3 py-2 text-sm font-medium rounded-md transition-colors',
            'text-gray-700 hover:text-gray-900 hover:bg-gray-100'  => $depth === 0,
            'text-gray-600 hover:text-gray-900 hover:bg-gray-50 w-full' => $depth > 0,
            $item->css_class,
        ])
        @if ($item->target === '_blank') rel="noopener noreferrer" @endif
        @if (rtrim(url($item->resolvedUrl()), '/') === rtrim(url()->current(), '/')) aria-current="page" @endif
    >
        {{ $item->title }}
        @if ($item->children->isNotEmpty() && $depth === 0)
            <svg class="inline-block ml-0.5 w-3 h-3 opacity-60" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06z"/>
            </svg>
        @endif
    </a>

    @if ($item->children->isNotEmpty())
        <ul
            role="list"
            @class([
                'absolute left-0 top-full min-w-48 py-1 bg-white border border-gray-200 rounded-lg shadow-lg z-50',
                'hidden group-hover:block' => $depth === 0,
                'ml-4' => $depth > 0,
            ])
        >
            @foreach ($item->children as $child)
                <x-cms.nav-item :item="$child" :depth="$depth + 1" />
            @endforeach
        </ul>
    @endif
</li>

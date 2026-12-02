<header class="bg-white border-b border-gray-200 sticky top-0 z-40">
    <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" aria-label="Main navigation">
        <div class="flex items-center justify-between h-16">

            {{-- Logo / Site name --}}
            <a href="{{ route('page.home') }}" class="text-xl font-bold text-gray-900 hover:text-gray-700 transition-colors">
                {{ config('site.name') }}
            </a>

            {{-- Desktop menu --}}
            @if ($primaryNav && $primaryNav->items->isNotEmpty())
                <ul class="hidden md:flex items-center gap-1" role="list">
                    @foreach ($primaryNav->items as $item)
                        <x-cms.nav-item :item="$item" />
                    @endforeach
                </ul>
            @endif

            {{-- Mobile menu button --}}
            <button
                type="button"
                class="md:hidden inline-flex items-center justify-center p-2 rounded-md text-gray-500 hover:text-gray-700 hover:bg-gray-100"
                aria-controls="mobile-menu"
                aria-expanded="false"
                onclick="this.setAttribute('aria-expanded', this.getAttribute('aria-expanded') === 'true' ? 'false' : 'true');
                         document.getElementById('mobile-menu').classList.toggle('hidden');"
            >
                <span class="sr-only">Open menu</span>
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                </svg>
            </button>
        </div>

        {{-- Mobile menu panel --}}
        @if ($primaryNav && $primaryNav->items->isNotEmpty())
            <div id="mobile-menu" class="hidden md:hidden pb-3 border-t border-gray-100">
                <ul class="mt-2 space-y-1" role="list">
                    @foreach ($primaryNav->items as $item)
                        <li>
                            <a href="{{ $item->resolvedUrl() }}"
                               target="{{ $item->target }}"
                               class="block px-3 py-2 text-base font-medium text-gray-700 hover:bg-gray-50 rounded-md {{ $item->css_class }}">
                                {{ $item->title }}
                            </a>
                            @foreach ($item->children as $child)
                                <a href="{{ $child->resolvedUrl() }}"
                                   target="{{ $child->target }}"
                                   class="block pl-6 pr-3 py-1.5 text-sm text-gray-600 hover:bg-gray-50 rounded-md {{ $child->css_class }}">
                                    {{ $child->title }}
                                </a>
                            @endforeach
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </nav>
</header>

<footer class="bg-gray-50 border-t border-gray-200 mt-auto">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4">

            <p class="text-sm text-gray-500">
                &copy; {{ date('Y') }} {{ config('site.name') }}. All rights reserved.
            </p>

            @if ($footerNav && $footerNav->items->isNotEmpty())
                <nav aria-label="Footer navigation">
                    <ul class="flex flex-wrap gap-x-6 gap-y-1" role="list">
                        @foreach ($footerNav->items as $item)
                            <li>
                                <a href="{{ $item->resolvedUrl() }}"
                                   target="{{ $item->target }}"
                                   class="text-sm text-gray-500 hover:text-gray-700 transition-colors {{ $item->css_class }}">
                                    {{ $item->title }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endif

        </div>
    </div>
</footer>

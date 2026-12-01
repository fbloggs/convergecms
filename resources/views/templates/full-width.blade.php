@extends('layouts.app')

@section('content')
    {{-- Full-bleed header --}}
    <div class="bg-gray-50 border-b border-gray-200 py-12 px-4">
        <div class="max-w-7xl mx-auto">
            <h1 class="text-4xl font-bold tracking-tight text-gray-900">
                {{ $page->title }}
            </h1>
            @if ($page->excerpt)
                <p class="mt-4 text-xl text-gray-500 max-w-3xl leading-relaxed">
                    {{ $page->excerpt }}
                </p>
            @endif
        </div>
    </div>

    {{-- Full-width content --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        @if ($page->content)
            <div class="prose prose-lg prose-gray max-w-none">
                {!! \App\Support\TiptapRenderer::toHtml($page->content) !!}
            </div>
        @endif

        @yield('content-extra')
    </div>
@endsection

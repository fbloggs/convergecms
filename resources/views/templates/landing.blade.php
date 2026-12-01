@extends('layouts.app', ['mainClass' => 'flex-1'])

@section('content')
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-gray-900 to-gray-700 text-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-24 text-center">
            <h1 class="text-5xl sm:text-6xl font-extrabold tracking-tight leading-tight">
                {{ $page->title }}
            </h1>
            @if ($page->excerpt)
                <p class="mt-6 text-xl sm:text-2xl text-gray-300 max-w-2xl mx-auto leading-relaxed">
                    {{ $page->excerpt }}
                </p>
            @endif
            @yield('hero-cta')
        </div>
    </section>

    {{-- Body content --}}
    @if ($page->content)
        <section class="max-w-5xl mx-auto px-4 sm:px-6 py-16">
            <div class="prose prose-lg prose-gray max-w-none">
                {!! \App\Support\TiptapRenderer::toHtml($page->content) !!}
            </div>
        </section>
    @endif

    @yield('landing-sections')
@endsection

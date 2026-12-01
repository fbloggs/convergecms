@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="lg:grid lg:grid-cols-3 lg:gap-10">

            {{-- Main --}}
            <article class="lg:col-span-2">
                <header class="mb-8">
                    <h1 class="text-4xl font-bold tracking-tight text-gray-900">
                        {{ $page->title }}
                    </h1>
                    @if ($page->excerpt)
                        <p class="mt-3 text-xl text-gray-500 leading-relaxed">
                            {{ $page->excerpt }}
                        </p>
                    @endif
                </header>

                @if ($page->content)
                    <div class="prose prose-lg prose-gray max-w-none">
                        {!! \App\Support\TiptapRenderer::toHtml($page->content) !!}
                    </div>
                @endif
            </article>

            {{-- Sidebar --}}
            <aside class="mt-10 lg:mt-0 lg:col-span-1">
                <div class="sticky top-20 space-y-6">
                    @yield('sidebar')
                </div>
            </aside>

        </div>
    </div>
@endsection

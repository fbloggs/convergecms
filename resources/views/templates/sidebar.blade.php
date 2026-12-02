@extends('layouts.app')

@section('content')
    @include('templates.partials.page-hero')

    <div class="cms-page-body is-wide">
        <div class="lg:grid lg:grid-cols-3 lg:gap-16">

            {{-- Main --}}
            <article class="lg:col-span-2">
                @if ($page->content)
                    <div class="cms-prose">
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

@extends('layouts.app')

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">

        <header class="mb-10">
            <h1 class="text-4xl font-bold tracking-tight text-gray-900">
                {{ $page->title }}
            </h1>
            @if ($page->excerpt)
                <p class="mt-4 text-xl text-gray-500 leading-relaxed">
                    {{ $page->excerpt }}
                </p>
            @endif
        </header>

        @if ($page->content)
            <div class="prose prose-lg prose-gray max-w-none">
                {!! \App\Support\TiptapRenderer::toHtml($page->content) !!}
            </div>
        @endif

    </div>
@endsection

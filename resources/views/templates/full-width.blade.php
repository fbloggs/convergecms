@extends('layouts.app')

@section('content')
    @include('templates.partials.page-hero')

    <div class="cms-page-body is-wide">
        @if ($page->content)
            <div class="cms-prose">
                {!! \App\Support\TiptapRenderer::toHtml($page->content) !!}
            </div>
        @endif

        @yield('content-extra')
    </div>
@endsection

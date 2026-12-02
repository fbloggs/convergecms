@extends('layouts.app')

@section('content')
    @include('templates.partials.page-hero')

    @if ($page->content)
        <div class="cms-page-body is-narrow">
            <div class="cms-prose">
                {!! \App\Support\TiptapRenderer::toHtml($page->content) !!}
            </div>
        </div>
    @endif
@endsection

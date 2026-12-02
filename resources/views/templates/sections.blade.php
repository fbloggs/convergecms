@extends('layouts.app')

@section('content')
    <div class="cms-sections">
        @forelse ($page->sections ?? [] as $section)
            @includeIf('sections.' . ($section['type'] ?? ''), ['data' => $section['data'] ?? []])
        @empty
            <section class="cms-text"><div class="cms-text-inner"><h1>{{ $page->title }}</h1></div></section>
        @endforelse
    </div>
@endsection

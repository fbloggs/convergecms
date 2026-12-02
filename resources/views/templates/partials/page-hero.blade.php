{{-- Title band shared by the text templates (default, full width, sidebar). --}}
<header class="cms-page-hero">
    <h1>{{ $page->title }}</h1>
    <div class="cms-divider"></div>
    @if ($page->excerpt)
        <p class="cms-page-excerpt">{{ $page->excerpt }}</p>
    @endif
</header>

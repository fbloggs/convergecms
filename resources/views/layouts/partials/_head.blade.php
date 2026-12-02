<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="csrf-token" content="{{ csrf_token() }}">

{{-- ── Title ──────────────────────────────────────────────────────────── --}}
<title>
    @isset($page)
        {{ $page->meta_title ?: ($page->title . ' | ' . config('site.name')) }}
    @else
        {{ config('site.name') }}
    @endisset
</title>

{{-- ── Core SEO ────────────────────────────────────────────────────────── --}}
@isset($page)
    @if ($page->meta_description)
        <meta name="description" content="{{ $page->meta_description }}">
    @endif
    @if ($page->meta_keywords)
        <meta name="keywords" content="{{ $page->meta_keywords }}">
    @endif

    <meta name="robots" content="{{ $page->robots ?? 'index,follow' }}">
    <link rel="canonical" href="{{ $page->canonical_url ?: request()->url() }}">

    {{-- ── Open Graph ─────────────────────────────────────────────────── --}}
    <meta property="og:type"        content="website">
    <meta property="og:site_name"   content="{{ config('site.name') }}">
    <meta property="og:url"         content="{{ request()->url() }}">
    <meta property="og:title"       content="{{ $page->og_title ?: ($page->meta_title ?: $page->title) }}">
    @if ($page->og_description || $page->meta_description)
        <meta property="og:description" content="{{ $page->og_description ?: $page->meta_description }}">
    @endif
    @php $ogImage = $page->getFirstMediaUrl('og_image') @endphp
    @if ($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
    @endif

    {{-- ── Twitter Card ──────────────────────────────────────────────── --}}
    <meta name="twitter:card"  content="summary_large_image">
    <meta name="twitter:title" content="{{ $page->og_title ?: ($page->meta_title ?: $page->title) }}">
    @if ($page->og_description || $page->meta_description)
        <meta name="twitter:description" content="{{ $page->og_description ?: $page->meta_description }}">
    @endif
    @if ($ogImage)
        <meta name="twitter:image" content="{{ $ogImage }}">
    @endif

    {{-- ── JSON-LD ─────────────────────────────────────────────────────── --}}
    @if ($page->schema_markup)
        <script type="application/ld+json">{!! json_encode($page->schema_markup, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @endif
@endisset

@yield('head-extra')

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    @include('layouts.partials._head')
    @fonts
    {{-- Active theme colours and fonts (admin → Theme) as CSS variables --}}
    <style id="cms-theme">{!! \App\Models\Theme::current()->css() !!}</style>
    @stack('head')
</head>
<body class="cms-site min-h-screen flex flex-col antialiased">

    @include('layouts.partials._nav')

    <main id="main-content" tabindex="-1" class="{{ $mainClass ?? 'flex-1' }}">
        @yield('content')
    </main>

    @include('layouts.partials._footer')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('scripts')

</body>
</html>

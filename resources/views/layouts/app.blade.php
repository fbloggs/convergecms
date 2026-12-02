<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    @include('layouts.partials._head')
    @fonts
    @stack('head')
</head>
<body class="min-h-screen flex flex-col bg-white text-gray-900 antialiased">

    @include('layouts.partials._nav')

    <main id="main-content" tabindex="-1" class="{{ $mainClass ?? 'flex-1' }}">
        @yield('content')
    </main>

    @include('layouts.partials._footer')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('scripts')

</body>
</html>

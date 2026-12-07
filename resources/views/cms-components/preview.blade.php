{{-- Standalone page shown in the admin's live preview iframe: the site's own CSS and theme. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    @fonts
    @vite(['resources/css/app.css'])
    <style>{!! \App\Models\Theme::current()->css() !!}</style>
    <style>
        body { margin: 0; }
        .cms-sections { padding: 1.5rem; min-height: 0; }
        .cms-preview-grid { display: grid; grid-template-columns: repeat({{ $count }}, minmax(0, {{ $count > 1 ? '1fr' : '340px' }})); gap: 1.5rem; justify-content: center; }
    </style>
</head>
<body class="cms-site">
    <div class="cms-sections">
        <div class="cms-preview-grid">
            @for ($i = 0; $i < $count; $i++)
                @include('cms-components.card', ['component' => $component, 'slots' => [], 'preview' => true])
            @endfor
        </div>
    </div>
</body>
</html>

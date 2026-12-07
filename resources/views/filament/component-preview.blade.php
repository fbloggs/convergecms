{{-- Live preview of a component being edited: the site's own markup and CSS in an iframe. --}}
@php
    $component = new \App\Models\DesignComponent(['container' => $container, 'elements' => $elements]);
    $html = view('cms-components.preview', ['component' => $component, 'count' => 1])->render();
@endphp
<iframe
    title="Component preview"
    srcdoc="{{ $html }}"
    style="width: 100%; min-height: 200px; border: 0; border-radius: 0.5rem; background: #faf7f2"
    onload="this.style.height = (this.contentDocument.documentElement.scrollHeight + 4) + 'px'"
></iframe>

<section{!! \App\Support\SectionDesign::attributes($data, ['cms-text']) !!}>
    <div class="cms-text-inner cms-box">
        <h2>{{ $data['heading'] ?? '' }}</h2>
        @if ($data['divider'] ?? true)
            <div class="cms-divider"></div>
        @endif
        <div class="cms-rich">{!! \App\Support\TiptapRenderer::toHtml($data['body'] ?? null) !!}</div>
    </div>
</section>

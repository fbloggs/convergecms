{{-- One block in the page builder's "Add section" picker: thumbnail, name, description. Styles: styles.blade.php. --}}
<span class="cms-block-card">
    <span class="cms-block-thumb">
        <svg viewBox="0 0 160 96" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
            <rect class="t-bg" width="160" height="96" rx="6"/>
            @include('filament.block-picker.thumbs.'.$type)
        </svg>
    </span>
    <span class="cms-block-name">{{ $label }}</span>
    <span class="cms-block-desc">{{ $description }}</span>
</span>

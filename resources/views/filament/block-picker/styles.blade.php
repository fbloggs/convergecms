{{-- Admin styles for the page builder's "Add section" picker (card.blade.php). --}}
<style>
    .fi-dropdown-list-item:has(.cms-block-card) { align-items: flex-start; padding: .5rem; height: 100%; }
    .fi-dropdown-list-item:has(.cms-block-card) > .fi-icon { display: none; }
    .fi-dropdown-list-item-label:has(.cms-block-card) { white-space: normal; overflow: visible; text-overflow: clip; width: 100%; }
    .cms-block-card { display: flex; flex-direction: column; gap: .25rem; text-align: start; width: 100%; }
    .cms-block-thumb { display: block; margin-bottom: .25rem; }
    .cms-block-thumb svg { display: block; width: 100%; height: auto; border-radius: .375rem; outline: 1px solid var(--gray-200); }
    .fi-dropdown-list-item:hover .cms-block-thumb svg, .fi-dropdown-list-item:focus-visible .cms-block-thumb svg { outline: 2px solid var(--primary-500); }
    .cms-block-name { font-weight: 600; color: var(--gray-950); }
    .cms-block-desc { font-size: .75rem; line-height: 1.1rem; color: var(--gray-500); }
    .cms-block-thumb .t-bg { fill: #fff; }
    .cms-block-thumb .t-ink { fill: var(--gray-700); }
    .cms-block-thumb .t-soft { fill: var(--gray-200); }
    .cms-block-thumb .t-dark { fill: var(--gray-800); }
    .cms-block-thumb .t-on-dark { fill: #fff; }
    .cms-block-thumb .t-accent { fill: var(--primary-500); }
    .cms-block-thumb .t-card { fill: #fff; stroke: var(--gray-200); }
    .cms-block-thumb .t-field { fill: #fff; stroke: var(--gray-300); }
    .dark .cms-block-thumb svg { outline-color: var(--gray-700); }
    .dark .cms-block-name { color: #fff; }
    .dark .cms-block-desc { color: var(--gray-400); }
    .dark .cms-block-thumb .t-bg, .dark .cms-block-thumb .t-card, .dark .cms-block-thumb .t-field { fill: var(--gray-900); }
    .dark .cms-block-thumb .t-ink { fill: var(--gray-300); }
    .dark .cms-block-thumb .t-card, .dark .cms-block-thumb .t-field { stroke: var(--gray-700); }
    .dark .cms-block-thumb .t-soft { fill: var(--gray-700); }
    .dark .cms-block-thumb .t-dark { fill: var(--gray-950); }
</style>

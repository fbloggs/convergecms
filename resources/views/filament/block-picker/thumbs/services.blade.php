<rect class="t-soft" x="66" y="7" width="28" height="4" rx="2"/>
<rect class="t-ink" x="48" y="14" width="64" height="7" rx="3"/>
@foreach ([14, 84] as $x)
    <rect class="t-card" x="{{ $x }}" y="28" width="62" height="60" rx="4"/>
    <circle class="t-accent" cx="{{ $x + 11 }}" cy="39" r="5"/>
    <rect class="t-ink" x="{{ $x + 20 }}" y="36" width="30" height="6" rx="3"/>
    <rect class="t-ink" opacity=".6" x="{{ $x + 6 }}" y="50" width="14" height="3.5" rx="1.75"/>
    <rect class="t-soft" x="{{ $x + 24 }}" y="50" width="32" height="3.5" rx="1.75"/>
    <rect class="t-ink" opacity=".6" x="{{ $x + 6 }}" y="58" width="14" height="3.5" rx="1.75"/>
    <rect class="t-soft" x="{{ $x + 24 }}" y="58" width="26" height="3.5" rx="1.75"/>
    <rect class="t-accent" x="{{ $x + 6 }}" y="70" width="28" height="9" rx="4.5"/>
@endforeach

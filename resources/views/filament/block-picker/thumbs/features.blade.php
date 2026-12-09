<rect class="t-ink" x="50" y="10" width="60" height="7" rx="3"/>
@foreach ([10, 58, 106] as $x)
    <rect class="t-card" x="{{ $x }}" y="26" width="44" height="58" rx="4"/>
    <circle class="t-accent" cx="{{ $x + 22 }}" cy="40" r="6"/>
    <rect class="t-ink" x="{{ $x + 9 }}" y="52" width="26" height="5" rx="2.5"/>
    <rect class="t-soft" x="{{ $x + 6 }}" y="62" width="32" height="3.5" rx="1.75"/>
    <rect class="t-soft" x="{{ $x + 9 }}" y="69" width="26" height="3.5" rx="1.75"/>
@endforeach

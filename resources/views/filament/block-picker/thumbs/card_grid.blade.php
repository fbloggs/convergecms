@foreach ([10, 58, 106] as $x)
    <rect class="t-card" x="{{ $x }}" y="14" width="44" height="70" rx="4"/>
    <path class="t-soft" d="M{{ $x }} 18 Q{{ $x }} 14 {{ $x + 4 }} 14 L{{ $x + 40 }} 14 Q{{ $x + 44 }} 14 {{ $x + 44 }} 18 L{{ $x + 44 }} 42 L{{ $x }} 42 Z"/>
    <rect class="t-ink" x="{{ $x + 6 }}" y="49" width="30" height="5" rx="2.5"/>
    <rect class="t-soft" x="{{ $x + 6 }}" y="59" width="32" height="3.5" rx="1.75"/>
    <rect class="t-soft" x="{{ $x + 6 }}" y="66" width="24" height="3.5" rx="1.75"/>
    <rect class="t-accent" x="{{ $x + 6 }}" y="74" width="16" height="4" rx="2"/>
@endforeach

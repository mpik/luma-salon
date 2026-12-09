@props(['label', 'value', 'current' => null, 'previous' => null, 'invert' => false, 'hint' => null])
@php
    $delta = null;
    if ($current !== null && $previous !== null && (float) $previous != 0.0 && abs(($current - $previous) / $previous) < 5) {
        $delta = round(($current - $previous) / abs($previous) * 100, 1);
    }
    $good = $delta !== null && ($invert ? $delta < 0 : $delta > 0);
@endphp
<div class="tile">
    <div class="text-xs text-zinc-500">{{ $label }}</div>
    <div class="mt-1.5 text-[22px] leading-none font-medium tracking-tight tabular-nums text-zinc-900">{{ $value }}</div>
    <div class="mt-2.5 flex items-center gap-1.5 text-xs">
        @if ($delta !== null)
            <span @class(['inline-flex items-center gap-0.5 rounded-full px-2 py-0.5 font-medium tabular-nums', 'bg-emerald-50 text-emerald-700' => $good, 'bg-rose-50 text-rose-700' => ! $good && $delta != 0, 'bg-zinc-100 text-zinc-600' => $delta == 0])>
                {{ $delta > 0 ? '↑' : ($delta < 0 ? '↓' : '') }} {{ abs($delta) }}%
            </span>
            <span class="text-zinc-500">vs prev.</span>
        @elseif ($hint)
            <span class="text-zinc-500">{{ $hint }}</span>
        @endif
    </div>
</div>

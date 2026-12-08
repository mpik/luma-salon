@props(['color' => 'zinc'])
@php
$map = [
    'zinc' => 'bg-zinc-100 text-zinc-700 ring-zinc-500/20',
    'sky' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
    'amber' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
    'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    'rose' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
    'brand' => 'bg-brand-50 text-brand-700 ring-brand-600/20',
    'violet' => 'bg-violet-50 text-violet-700 ring-violet-600/20',
];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset '.($map[$color] ?? $map['zinc'])]) }}>{{ $slot }}</span>

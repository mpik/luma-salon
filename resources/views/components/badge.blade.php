@props(['color' => 'zinc', 'dot' => true])
@php
$map = [
    'zinc' => ['bg-zinc-100 text-zinc-600', 'bg-zinc-400'],
    'sky' => ['bg-sky-50 text-sky-700', 'bg-sky-500'],
    'amber' => ['bg-amber-50 text-amber-800', 'bg-amber-500'],
    'emerald' => ['bg-emerald-50 text-emerald-700', 'bg-emerald-500'],
    'rose' => ['bg-rose-50 text-rose-700', 'bg-rose-500'],
    'brand' => ['bg-brand-50 text-brand-700', 'bg-brand-500'],
    'violet' => ['bg-violet-50 text-violet-700', 'bg-violet-500'],
];
[$tone, $dotTone] = $map[$color] ?? $map['zinc'];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap '.$tone]) }}>@if ($dot)<span class="size-1.5 rounded-full {{ $dotTone }}"></span>@endif{{ $slot }}</span>

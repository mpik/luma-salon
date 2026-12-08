@props(['href', 'icon', 'active' => false])
<a href="{{ $href }}" @class([
    'group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition',
    'bg-brand-50 text-brand-700' => $active,
    'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900' => ! $active,
])>
    <x-icon :name="$icon" @class(['size-5 shrink-0', 'text-brand-600' => $active, 'text-zinc-400 group-hover:text-zinc-600' => ! $active]) />
    {{ $slot }}
</a>

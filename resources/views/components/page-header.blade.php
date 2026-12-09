@props(['title', 'subtitle' => null])
<div class="panel mb-4 flex flex-col gap-4 px-7 py-6 sm:flex-row sm:items-center sm:justify-between">
    <div class="min-w-0">
        <h1 class="text-[28px] leading-tight font-normal tracking-tight text-zinc-900 sm:text-[32px]">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-sm text-zinc-500">{{ $subtitle }}</p>
        @endif
        @isset($filters)
            <div class="mt-4 flex flex-wrap items-center gap-2">{{ $filters }}</div>
        @endisset
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>

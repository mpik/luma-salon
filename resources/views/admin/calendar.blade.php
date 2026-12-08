@php
    $pxPerMin = 1.6;
    $top = fn ($dt) => (($dt->hour * 60 + $dt->minute) - $open * 60) * $pxPerMin;
    $height = ($close - $open) * 60 * $pxPerMin;
    $isToday = $day->isToday();
@endphp
<x-admin-layout title="Calendar">
    <x-page-header :title="$day->format('l, F j')" :subtitle="$hours && ! $hours->is_closed ? 'Open '.date('g:i A', strtotime($hours->open_time)).' – '.date('g:i A', strtotime($hours->close_time)) : 'Salon closed'">
        <x-slot:actions>
            <div class="flex items-center rounded-lg border border-zinc-300 bg-white">
                <a href="{{ route('admin.calendar', ['date' => $day->subDay()->toDateString()]) }}" class="p-2 text-zinc-500 hover:text-zinc-900"><x-icon name="chevron-left" class="size-4" /></a>
                <a href="{{ route('admin.calendar') }}" class="border-x border-zinc-200 px-3 py-1.5 text-sm font-medium">Today</a>
                <a href="{{ route('admin.calendar', ['date' => $day->addDay()->toDateString()]) }}" class="p-2 text-zinc-500 hover:text-zinc-900"><x-icon name="chevron-right" class="size-4" /></a>
            </div>
            <form><input type="date" name="date" value="{{ $day->toDateString() }}" onchange="this.form.submit()" class="input w-40"></form>
            @unless (auth()->user()->isStylist())
                <a href="{{ route('admin.bookings.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> New booking</a>
            @endunless
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-x-auto">
        <div class="flex min-w-max">
            {{-- Time gutter --}}
            <div class="sticky left-0 z-10 w-16 shrink-0 border-r border-zinc-200 bg-white">
                <div class="h-16 border-b border-zinc-200"></div>
                <div class="relative" style="height: {{ $height }}px">
                    @for ($h = $open; $h < $close; $h++)
                        <div class="absolute right-2 -translate-y-1/2 text-xs text-zinc-400" style="top: {{ ($h - $open) * 60 * $pxPerMin }}px">{{ date('g A', mktime($h, 0)) }}</div>
                    @endfor
                </div>
            </div>

            @foreach ($staff as $member)
                @php $shift = $member->schedules->first(); @endphp
                <div class="w-56 shrink-0 border-r border-zinc-100 last:border-r-0">
                    <div class="flex h-16 items-center gap-3 border-b border-zinc-200 px-3">
                        <span class="grid size-8 place-items-center rounded-full text-xs font-semibold text-white" style="background: {{ $member->calendar_color }}">{{ $member->initials() }}</span>
                        <div class="min-w-0">
                            <div class="truncate text-sm font-medium">{{ $member->name }}</div>
                            <div class="text-xs text-zinc-500">{{ $shift ? date('g:i', strtotime($shift->start_time)).'–'.date('g:i A', strtotime($shift->end_time)) : 'Day off' }}</div>
                        </div>
                    </div>
                    <div class="relative" style="height: {{ $height }}px; background-image: repeating-linear-gradient(to bottom, #f4f4f5 0 1px, transparent 1px {{ 60 * $pxPerMin }}px)">
                        {{-- Off-shift shading --}}
                        @if (! $shift)
                            <div class="absolute inset-0 bg-zinc-100/70 bg-[repeating-linear-gradient(45deg,transparent_0_6px,#e4e4e7_6px_7px)]"></div>
                        @else
                            @php $s = $day->setTimeFromTimeString($shift->start_time); $e = $day->setTimeFromTimeString($shift->end_time); @endphp
                            <div class="absolute inset-x-0 top-0 bg-zinc-100/70" style="height: {{ max(0, $top($s)) }}px"></div>
                            <div class="absolute inset-x-0 bottom-0 bg-zinc-100/70" style="top: {{ min($height, $top($e)) }}px"></div>
                        @endif

                        @foreach ($timeOff[$member->id] ?? [] as $off)
                            @php $s = max($off->start_at->toImmutable(), $day->setTime($open, 0)); $e = min($off->end_at->toImmutable(), $day->setTime($close, 0)); @endphp
                            <div class="absolute inset-x-1 rounded-md border border-dashed border-zinc-300 bg-zinc-50 p-2 text-xs text-zinc-500" style="top: {{ $top($s) }}px; height: {{ max(20, $s->diffInMinutes($e) * $pxPerMin) }}px">Time off · {{ $off->reason }}</div>
                        @endforeach

                        @foreach ($bookings[$member->id] ?? [] as $b)
                            @php $h = max(28, $b->start_at->diffInMinutes($b->end_at) * $pxPerMin - 2); @endphp
                            <a href="{{ route('admin.bookings.show', $b) }}"
                               class="absolute inset-x-1 overflow-hidden rounded-md border-l-4 px-2 py-1 text-xs shadow-xs transition hover:z-10 hover:shadow-md {{ $b->status === 'no_show' ? 'opacity-50' : '' }}"
                               style="top: {{ $top($b->start_at) }}px; height: {{ $h }}px; border-color: {{ $member->calendar_color }}; background: {{ $member->calendar_color }}14">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="font-semibold text-zinc-900">{{ $b->start_at->format('g:i') }}</span>
                                    @if ($b->status === 'completed')<x-icon name="check" class="size-3.5 text-emerald-600" />@elseif ($b->status === 'pending')<span class="rounded bg-amber-100 px-1 text-[10px] text-amber-800">pending</span>@elseif ($b->status === 'no_show')<span class="text-[10px] text-rose-600">no-show</span>@endif
                                </div>
                                <div class="truncate font-medium text-zinc-800">{{ $b->customer->name }}</div>
                                @if ($h > 50)<div class="truncate text-zinc-500">{{ $b->items->pluck('service_name')->implode(', ') }}</div>@endif
                            </a>
                        @endforeach

                        @if ($isToday && now()->hour >= $open && now()->hour < $close)
                            <div class="pointer-events-none absolute inset-x-0 z-20 border-t-2 border-brand-500" style="top: {{ $top(now()) }}px"></div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-admin-layout>

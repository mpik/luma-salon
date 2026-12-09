@php
    $user = auth()->user();
    $sym = \App\Models\Setting::get('currency_symbol');
    $active = $today->whereNotIn('status', ['cancelled', 'no_show']);
    $dayStart = 9 * 60; $dayEnd = 20 * 60; $span = $dayEnd - $dayStart;
    $pos = fn ($t) => max(0, min(100, (($t->hour * 60 + $t->minute) - $dayStart) / $span * 100));
    $nowPct = $pos(now());
    $lanes = $active->groupBy('staff_id');
    $statusLabel = fn ($s) => ucfirst(str_replace('_', '-', $s));
@endphp
<x-admin-layout title="Dashboard">
    <x-page-header :title="'Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening')).', '.Str::before($user->name, ' ')" :subtitle="$user->isStylist() ? 'Your chair today, at a glance.' : 'Everything happening on the salon floor today · updates as bookings come in'">
        <x-slot:filters>
            <span class="chip-active">Today · {{ $today->count() }}</span>
            <a href="{{ route('admin.bookings.index', ['status' => 'pending']) }}" class="chip">Awaiting confirmation · {{ $pending }}</a>
            @isset($unpaid)<a href="{{ route('admin.invoices.index') }}" class="chip">Unpaid · {{ $unpaid }}</a>@endisset
            <a href="{{ route('admin.calendar') }}" class="chip">Calendar</a>
        </x-slot:filters>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1fr)_380px]">
        {{-- Main panel --}}
        <section class="panel min-w-0 p-7">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-2xl font-normal tracking-tight">Floor today <span class="text-zinc-500">· {{ now()->format('l') }}</span></h2>
                <span class="rounded-full bg-zinc-50 px-3 py-1 text-xs text-zinc-500 ring-1 ring-zinc-200/70">bar = appointment · width = duration</span>
            </div>

            {{-- Stylist timeline --}}
            <div class="relative mt-5 rounded-2xl bg-zinc-50 p-5 ring-1 ring-zinc-100">
                <div class="mb-3 ml-28 flex justify-between text-xs text-zinc-500 tabular-nums">
                    @for ($h = 9; $h <= 20; $h += 1)<span class="w-0 text-center">{{ $h > 12 ? $h - 12 : $h }}{{ $h >= 12 ? 'p' : 'a' }}</span>@endfor
                </div>
                <div class="relative space-y-2.5">
                    @forelse ($lanes as $staffId => $items)
                        @php $st = $items->first()->staff; @endphp
                        <div class="flex items-center gap-3">
                            <div class="flex w-25 shrink-0 items-center gap-2">
                                <span class="grid size-7 place-items-center rounded-full text-xs font-medium text-white" style="background: {{ $st->calendar_color }}">{{ Str::upper(Str::substr($st->name, 0, 1)) }}</span>
                                <span class="truncate text-sm text-zinc-700">{{ Str::before($st->name, ' ') }}</span>
                            </div>
                            <div class="relative h-10 flex-1 rounded-xl bg-white ring-1 ring-zinc-200/70">
                                @foreach ($items as $b)
                                    @php $l = $pos($b->start_at); $w = max(2.5, $pos($b->end_at) - $l); @endphp
                                    <a href="{{ route('admin.bookings.show', $b) }}" title="{{ $b->start_at->format('g:i A') }} · {{ $b->customer->name }} · {{ $b->items->pluck('service_name')->implode(', ') }}"
                                       @class([
                                           'absolute inset-y-1 flex items-center overflow-hidden rounded-lg px-2 text-xs whitespace-nowrap transition-[filter] hover:brightness-95',
                                           'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200' => $b->status === 'completed',
                                           'bg-amber-50 text-amber-800 ring-1 ring-amber-300' => $b->status === 'pending',
                                           'bg-brand-50 text-brand-800 ring-1 ring-brand-200' => in_array($b->status, ['confirmed', 'checked_in']),
                                       ])
                                       style="left: {{ $l }}%; width: {{ $w }}%">{{ Str::before($b->customer->name, ' ') }}</a>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-sm text-zinc-500">No appointments on the floor today.</div>
                    @endforelse
                    @if ($lanes->isNotEmpty() && $nowPct > 0 && $nowPct < 100)
                        <div class="pointer-events-none absolute inset-y-0 right-0 left-28"><div class="absolute inset-y-[-6px] w-px bg-rose-400" style="left: {{ $nowPct }}%"><span class="absolute -top-1.5 -left-[3px] size-[7px] rounded-full bg-rose-500"></span></div></div>
                    @endif
                </div>
                <div class="mt-4 flex flex-wrap gap-3 text-xs text-zinc-500">
                    <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-brand-500"></span>Confirmed</span>
                    <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-amber-500"></span>Pending</span>
                    <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-emerald-500"></span>Completed</span>
                    <span class="flex items-center gap-1.5"><span class="h-2 w-px bg-rose-500"></span>Now</span>
                </div>
            </div>

            {{-- Appointment list --}}
            <div class="mt-7 flex items-center justify-between">
                <h3 class="text-[15px] font-medium">Today's appointments</h3>
                <a href="{{ route('admin.bookings.index', ['from' => today()->toDateString(), 'to' => today()->toDateString()]) }}" class="text-xs text-zinc-500 hover:text-zinc-700">view all →</a>
            </div>
            <ul class="mt-3 space-y-2">
                @forelse ($today as $b)
                    <li>
                        <a href="{{ route('admin.bookings.show', $b) }}" @class(['flex items-center gap-4 rounded-2xl bg-white px-4 py-3 ring-1 ring-zinc-200/70 transition-colors hover:bg-zinc-50', 'opacity-60' => in_array($b->status, ['completed', 'cancelled', 'no_show'])])>
                            <div class="w-16 shrink-0 text-sm tabular-nums text-zinc-500">{{ $b->start_at->format('g:i A') }}</div>
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-sm font-medium">{{ $b->customer->name }} <span class="font-normal text-zinc-500">→ {{ $b->staff->name }}</span></div>
                            </div>
                            <div class="hidden w-56 truncate text-sm text-zinc-500 md:block">{{ $b->items->pluck('service_name')->implode(', ') }}</div>
                            <div class="hidden w-20 text-right text-sm tabular-nums text-zinc-500 sm:block">{{ money($b->total()) }}</div>
                            <div class="w-28 text-right"><x-badge :color="$b->statusColor()">{{ $statusLabel($b->status) }}</x-badge></div>
                        </a>
                    </li>
                @empty
                    <li class="rounded-2xl py-10 text-center text-sm text-zinc-500 ring-1 ring-zinc-200/70">No appointments today.</li>
                @endforelse
            </ul>
        </section>

        {{-- Side panel --}}
        <aside class="panel flex flex-col gap-6 self-start p-6 xl:sticky xl:top-24">
            @if ($next)
                <div>
                    <div class="eyebrow">Up next · {{ $next->start_at->diffForHumans() }}</div>
                    <div class="mt-3 flex items-start gap-3">
                        <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600"><x-icon name="users" class="size-5" /></span>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-xl font-normal tracking-tight">{{ $next->customer->name }}</div>
                            <div class="truncate text-xs text-zinc-500">{{ $next->items->pluck('service_name')->implode(', ') }} · with {{ $next->staff->name }}</div>
                        </div>
                        <x-badge :color="$next->statusColor()">{{ $statusLabel($next->status) }}</x-badge>
                    </div>
                    <div class="mt-4 grid grid-cols-3 gap-2">
                        <div class="tile p-3"><div class="text-xs text-zinc-500">Starts</div><div class="mt-1 text-lg leading-none font-medium tabular-nums">{{ $next->start_at->format('g:i') }}</div></div>
                        <div class="tile p-3"><div class="text-xs text-zinc-500">Length</div><div class="mt-1 text-lg leading-none font-medium tabular-nums">{{ $next->start_at->diffInMinutes($next->end_at) }}m</div></div>
                        <div class="tile p-3"><div class="text-xs text-zinc-500">Ticket</div><div class="mt-1 text-lg leading-none font-medium tabular-nums">{{ money($next->total(), 0) }}</div></div>
                    </div>
                    @if ($next->customer->notes)
                        <div class="mt-3 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-100"><span class="font-medium">Client note:</span> {{ $next->customer->notes }}</div>
                    @endif
                </div>
            @endif

            <div>
                <div class="eyebrow">Today</div>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <x-kpi label="Appointments" :value="$today->count()" :hint="$today->where('status', 'completed')->count().' done'" />
                    @if (isset($collectedToday))
                        <x-kpi label="Collected" :value="money($collectedToday, 0)" :hint="'of '.money($expectedToday, 0)" />
                    @else
                        <x-kpi label="Next 7 days" :value="$upcomingWeek" hint="upcoming" />
                    @endif
                    <x-kpi label="To confirm" :value="$pending" hint="online requests" />
                    @if (isset($unpaid))
                        <x-kpi label="Unpaid" :value="$unpaid" hint="invoices open" />
                    @else
                        <x-kpi label="Next client" :value="$next?->start_at->format('g:i A') ?? '—'" :hint="$next ? Str::before($next->customer->name, ' ') : 'none left'" />
                    @endif
                </div>
            </div>

            @isset($kpis)
                <div>
                    <div class="flex items-center justify-between">
                        <div class="eyebrow">Last 30 days</div>
                        @php $d = $previous['revenue'] ? round(($kpis['revenue'] - $previous['revenue']) / $previous['revenue'] * 100, 1) : 0; @endphp
                        <span @class(['rounded-full px-2 py-0.5 text-xs font-medium tabular-nums', 'bg-emerald-50 text-emerald-700' => $d >= 0, 'bg-rose-50 text-rose-700' => $d < 0])>{{ $d >= 0 ? '↑' : '↓' }} {{ abs($d) }}%</span>
                    </div>
                    <div class="mt-2 text-3xl font-normal tracking-tight tabular-nums">{{ money($kpis['revenue'], 0) }}</div>
                    <div class="mt-3 h-28"><canvas data-chart="{{ json_encode(['type' => 'bar', 'format' => 'money', 'currency' => $sym, 'labels' => array_column($revenue, 'label'), 'series' => [['name' => 'Revenue', 'color' => '#2557e8', 'data' => array_column($revenue, 'revenue')]]]) }}" aria-label="Daily revenue, last 30 days"></canvas></div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <span class="rounded-full bg-zinc-50 px-3 py-1 text-xs text-zinc-600 ring-1 ring-zinc-200/70">{{ $kpis['completed'] }} visits</span>
                        <span class="rounded-full bg-zinc-50 px-3 py-1 text-xs text-zinc-600 ring-1 ring-zinc-200/70">{{ money($kpis['avg_ticket'], 0) }} avg ticket</span>
                        <span class="rounded-full bg-zinc-50 px-3 py-1 text-xs text-zinc-600 ring-1 ring-zinc-200/70">{{ $kpis['utilization'] }}% utilization</span>
                    </div>
                </div>
            @endisset

            @unless ($user->isStylist())
                <a href="{{ route('admin.bookings.create') }}" class="btn-primary w-full py-3.5 text-[15px]"><x-icon name="plus" class="size-4" /> New booking</a>
            @else
                <a href="{{ route('admin.calendar') }}" class="btn-primary w-full py-3.5 text-[15px]"><x-icon name="calendar" class="size-4" /> Open my calendar</a>
            @endunless
        </aside>
    </div>
</x-admin-layout>

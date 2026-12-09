@php $user = auth()->user(); $sym = \App\Models\Setting::get('currency_symbol'); @endphp
<x-admin-layout title="Dashboard">
    <x-page-header :title="'Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening')).', '.Str::before($user->name, ' ')" :subtitle="$user->isStylist() ? 'Your appointments for today.' : 'Here\'s what\'s happening at the salon today.'">
        <x-slot:actions>
            <a href="{{ route('admin.calendar') }}" class="btn-secondary"><x-icon name="calendar" class="size-4" /> Open calendar</a>
            @unless ($user->isStylist())<a href="{{ route('admin.bookings.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> New booking</a>@endunless
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-kpi label="Appointments today" :value="$today->count()" :hint="$today->where('status', 'completed')->count().' completed so far'" />
        @if (isset($collectedToday))
            <x-kpi label="Collected today" :value="money($collectedToday)" :hint="'of '.money($expectedToday).' booked'" />
        @else
            <x-kpi label="Next 7 days" :value="$upcomingWeek" hint="upcoming appointments" />
        @endif
        <x-kpi label="Awaiting confirmation" :value="$pending" hint="online bookings to review" />
        @if (isset($unpaid))
            <x-kpi label="Unpaid invoices" :value="$unpaid" hint="balance to collect" />
        @else
            <x-kpi label="Next client" :value="$next?->start_at->format('g:i A') ?? '—'" :hint="$next?->customer->name ?? 'No more today'" />
        @endif
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="card overflow-hidden xl:col-span-2">
            <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-3">
                <h2 class="font-semibold">Today's schedule</h2>
                <a href="{{ route('admin.bookings.index', ['from' => today()->toDateString(), 'to' => today()->toDateString()]) }}" class="text-sm font-medium text-brand-600 hover:underline">View all</a>
            </div>
            <ul class="divide-y divide-zinc-100">
                @forelse ($today as $b)
                    <li>
                        <a href="{{ route('admin.bookings.show', $b) }}" @class(['flex items-center gap-4 px-5 py-3 hover:bg-zinc-50', 'opacity-60' => $b->status === 'completed'])>
                            <div class="w-20 shrink-0 text-sm font-semibold whitespace-nowrap tabular-nums">{{ $b->start_at->format('g:i A') }}</div>
                            <span class="h-10 w-1 rounded-full" style="background: {{ $b->staff->calendar_color }}"></span>
                            <div class="min-w-0 flex-1">
                                <div class="truncate font-medium">{{ $b->customer->name }}</div>
                                <div class="truncate text-sm text-zinc-500">{{ $b->items->pluck('service_name')->implode(', ') }} · {{ $b->staff->name }}</div>
                            </div>
                            <div class="hidden text-sm tabular-nums text-zinc-600 sm:block">{{ money($b->total()) }}</div>
                            <x-badge :color="$b->statusColor()">{{ ucfirst(str_replace('_', '-', $b->status)) }}</x-badge>
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-zinc-400">No appointments today.</li>
                @endforelse
            </ul>
        </div>

        <div class="space-y-6">
            @if ($next)
                <div class="card bg-zinc-900 p-6 text-white">
                    <div class="text-sm text-zinc-400">Up next · {{ $next->start_at->diffForHumans() }}</div>
                    <div class="mt-2 text-xl font-semibold">{{ $next->customer->name }}</div>
                    <div class="mt-1 text-sm text-zinc-300">{{ $next->start_at->format('g:i A') }} · {{ $next->items->pluck('service_name')->implode(', ') }}</div>
                    <div class="mt-1 text-sm text-zinc-400">with {{ $next->staff->name }}</div>
                    @if ($next->customer->notes)<div class="mt-4 rounded-lg bg-white/10 p-3 text-sm">📝 {{ $next->customer->notes }}</div>@endif
                </div>
            @endif
            @isset($kpis)
                <div class="card p-6">
                    <div class="flex items-baseline justify-between">
                        <h2 class="font-semibold">Last 30 days</h2>
                        <a href="{{ route('admin.reports.index') }}" class="text-sm font-medium text-brand-600 hover:underline">Reports →</a>
                    </div>
                    <div class="mt-3 text-3xl font-semibold tracking-tight tabular-nums">{{ money($kpis['revenue'], 0) }}</div>
                    @php $d = $previous['revenue'] ? round(($kpis['revenue'] - $previous['revenue']) / $previous['revenue'] * 100, 1) : 0; @endphp
                    <div class="text-sm {{ $d >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $d >= 0 ? '▲' : '▼' }} {{ abs($d) }}% vs previous 30 days</div>
                    <div class="mt-4 h-32"><canvas data-chart="{{ json_encode(['type' => 'bar', 'format' => 'money', 'currency' => $sym, 'labels' => array_column($revenue, 'label'), 'series' => [['name' => 'Revenue', 'color' => '#c54234', 'data' => array_column($revenue, 'revenue')]]]) }}" aria-label="Daily revenue, last 30 days"></canvas></div>
                    <dl class="mt-4 grid grid-cols-3 gap-2 border-t border-zinc-100 pt-4 text-center text-xs text-zinc-500">
                        <div><dd class="text-base font-semibold text-zinc-900">{{ $kpis['completed'] }}</dd>visits</div>
                        <div><dd class="text-base font-semibold text-zinc-900">{{ money($kpis['avg_ticket'], 0) }}</dd>avg ticket</div>
                        <div><dd class="text-base font-semibold text-zinc-900">{{ $kpis['utilization'] }}%</dd>utilization</div>
                    </dl>
                </div>
            @endisset
        </div>
    </div>
</x-admin-layout>

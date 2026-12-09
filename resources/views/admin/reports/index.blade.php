@php
    $sym = \App\Models\Setting::get('currency_symbol');
    $q = ['from' => $report->from()->toDateString(), 'to' => $report->to()->toDateString()];
    $brand = '#2557e8';
    $maxHeat = max(1, collect($heatmap)->flatten()->max() ?? 1);
    $heatHours = range(9, 19);
    $ramp = ['#f4f7ff', '#e3ebff', '#c9d8ff', '#a3bdfd', '#7499f8', '#4a76f0', '#2557e8', '#1d45cc'];
@endphp
<x-admin-layout title="Reports">
    <x-page-header title="Reports" :subtitle="$report->from()->format('M j, Y').' – '.$report->to()->format('M j, Y')">
        <x-slot:actions>
            <form class="flex flex-wrap items-center gap-2" x-data>
                @foreach ([7 => '7D', 30 => '30D', 90 => '90D', 180 => '6M'] as $days => $label)
                    <a href="{{ route('admin.reports.index', ['from' => today()->subDays($days - 1)->toDateString(), 'to' => today()->toDateString()]) }}"
                       @class(['rounded-full px-3.5 py-1.5 text-sm', 'bg-brand-600 text-white' => $report->from()->isSameDay(today()->subDays($days - 1)) && $report->to()->isSameDay(today()), 'bg-white text-zinc-600 ring-1 ring-zinc-200 hover:bg-zinc-50' => ! ($report->from()->isSameDay(today()->subDays($days - 1)) && $report->to()->isSameDay(today()))])>{{ $label }}</a>
                @endforeach
                <input type="date" name="from" value="{{ $q['from'] }}" class="input w-36 py-1.5">
                <span class="text-zinc-500">–</span>
                <input type="date" name="to" value="{{ $q['to'] }}" class="input w-36 py-1.5">
                <button class="btn-secondary py-1.5">Apply</button>
            </form>
        </x-slot:actions>
    </x-page-header>

    {{-- KPIs --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-kpi label="Revenue" :value="money($kpis['revenue'], 0)" :current="$kpis['revenue']" :previous="$previous['revenue']" />
        <x-kpi label="Average ticket" :value="money($kpis['avg_ticket'])" :current="$kpis['avg_ticket']" :previous="$previous['avg_ticket']" />
        <x-kpi label="Completed appointments" :value="number_format($kpis['completed'])" :current="$kpis['completed']" :previous="$previous['completed']" />
        <x-kpi label="New clients" :value="number_format($kpis['new_customers'])" :current="$kpis['new_customers']" :previous="$previous['new_customers']" />
        <x-kpi label="Chair utilization" :value="$kpis['utilization'].'%'" :current="$kpis['utilization']" :previous="$previous['utilization']" />
        <x-kpi label="No-show rate" :value="$kpis['no_show_rate'].'%'" :current="$kpis['no_show_rate']" :previous="$previous['no_show_rate']" invert />
        <x-kpi label="Cancellation rate" :value="$kpis['cancel_rate'].'%'" :current="$kpis['cancel_rate']" :previous="$previous['cancel_rate']" invert />
        <x-kpi label="Booked online" :value="$kpis['online_share'].'%'" :current="$kpis['online_share']" :previous="$previous['online_share']" />
    </div>

    {{-- Revenue trend --}}
    <div class="card mt-6 p-6">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="font-semibold">Revenue</h2>
            <a href="{{ route('admin.reports.export', ['type' => 'revenue'] + $q) }}" class="inline-flex items-center gap-1 text-sm font-medium text-zinc-500 hover:text-zinc-900"><x-icon name="download" class="size-4" /> CSV</a>
        </div>
        <div class="h-72"><canvas data-chart="{{ json_encode(['type' => count($revenue) > 45 ? 'bar' : 'line', 'format' => 'money', 'currency' => $sym, 'labels' => array_column($revenue, 'label'), 'series' => [['name' => 'Revenue', 'color' => $brand, 'data' => array_column($revenue, 'revenue')]]]) }}" aria-label="Revenue over time"></canvas></div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
        {{-- Top services --}}
        <div class="card p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-semibold">Top services by revenue</h2>
                <a href="{{ route('admin.reports.export', ['type' => 'services'] + $q) }}" class="inline-flex items-center gap-1 text-sm font-medium text-zinc-500 hover:text-zinc-900"><x-icon name="download" class="size-4" /> CSV</a>
            </div>
            <div class="h-72"><canvas data-chart="{{ json_encode(['type' => 'bar', 'horizontal' => true, 'format' => 'money', 'currency' => $sym, 'labels' => array_column($services, 'service'), 'series' => [['name' => 'Revenue', 'color' => $brand, 'data' => array_map('floatval', array_column($services, 'revenue'))]]]) }}" aria-label="Top services"></canvas></div>
        </div>

        {{-- New vs returning --}}
        <div class="card p-6">
            <h2 class="mb-4 font-semibold">New vs returning clients</h2>
            <div class="h-72"><canvas data-chart="{{ json_encode(['type' => 'bar', 'stacked' => true, 'labels' => array_map(fn ($r) => date('M Y', strtotime($r->month.'-01')), $clients), 'series' => [['name' => 'Returning', 'color' => '#2557e8', 'data' => array_map('intval', array_column($clients, 'returning_clients'))], ['name' => 'New', 'color' => '#f47230', 'data' => array_map('intval', array_column($clients, 'new_clients'))]]]) }}" aria-label="New vs returning clients"></canvas></div>
        </div>
    </div>

    {{-- Staff performance --}}
    <div class="card mt-6 overflow-x-auto">
        <div class="flex items-center justify-between px-6 pt-6 pb-4">
            <h2 class="font-semibold">Stylist performance & commission</h2>
            <a href="{{ route('admin.reports.export', ['type' => 'staff'] + $q) }}" class="inline-flex items-center gap-1 text-sm font-medium text-zinc-500 hover:text-zinc-900"><x-icon name="download" class="size-4" /> CSV</a>
        </div>
        @php $maxRev = max(1, collect($staff)->max('revenue')); @endphp
        <table class="table-base">
            <thead><tr><th>Stylist</th><th class="w-1/4">Revenue</th><th>Commission</th><th>Appointments</th><th>Avg ticket</th><th>Clients</th><th>No-shows</th><th>Utilization</th></tr></thead>
            <tbody class="divide-y divide-zinc-100">
                @foreach ($staff as $s)
                    <tr>
                        <td class="whitespace-nowrap font-medium text-zinc-900"><span class="mr-2 inline-block size-2.5 rounded-full" style="background: {{ $s->calendar_color }}"></span>{{ $s->name }}</td>
                        <td>
                            <div class="flex items-center gap-3">
                                <div class="h-2 flex-1 rounded-full bg-zinc-100"><div class="h-2 rounded-full bg-brand-600" style="width: {{ $s->revenue / $maxRev * 100 }}%"></div></div>
                                <span class="w-20 text-right tabular-nums">{{ money($s->revenue, 0) }}</span>
                            </div>
                        </td>
                        <td class="tabular-nums">{{ money($s->commission) }} <span class="text-xs text-zinc-500">({{ (float) $s->commission_rate }}%)</span></td>
                        <td class="tabular-nums">{{ $s->completed }}</td>
                        <td class="tabular-nums">{{ money($s->avg_ticket) }}</td>
                        <td class="tabular-nums">{{ $s->unique_clients }}</td>
                        <td class="tabular-nums">{{ $s->no_shows }}</td>
                        <td class="tabular-nums">{{ $s->utilization }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Busiest times heatmap --}}
        <div class="card p-6 xl:col-span-2">
            <h2 class="font-semibold">Busiest times</h2>
            <p class="mb-4 text-sm text-zinc-500">Appointments starting in each hour. Use it to plan staffing and off-peak promotions.</p>
            <div class="overflow-x-auto">
                <table class="w-full border-separate border-spacing-0.5 text-xs">
                    <thead><tr><th></th>@foreach ($heatHours as $h)<th class="pb-1 font-normal text-zinc-500">{{ date('ga', mktime($h, 0)) }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ([2, 3, 4, 5, 6, 0] as $d)
                            <tr>
                                <th class="pr-2 text-left font-normal text-zinc-500">{{ substr(\App\Models\BusinessHour::DAYS[$d], 0, 3) }}</th>
                                @foreach ($heatHours as $h)
                                    @php $v = $heatmap[$d][$h] ?? 0; $step = $v ? min(7, (int) floor($v / $maxHeat * 7.999)) : null; @endphp
                                    <td title="{{ \App\Models\BusinessHour::DAYS[$d] }} {{ date('g A', mktime($h, 0)) }}: {{ $v }} appointments"
                                        class="h-8 min-w-9 rounded text-center tabular-nums {{ $step !== null && $step >= 5 ? 'text-white' : 'text-zinc-600' }}"
                                        style="background: {{ $step === null ? '#fafafa' : $ramp[$step] }}">{{ $v ?: '' }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3 flex items-center gap-2 text-xs text-zinc-500">Fewer <span class="flex">@foreach ($ramp as $c)<span class="h-2.5 w-5" style="background: {{ $c }}"></span>@endforeach</span> More</div>
        </div>

        {{-- Payment methods --}}
        <div class="card p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-semibold">Payment methods</h2>
                <a href="{{ route('admin.reports.export', ['type' => 'payments'] + $q) }}" class="inline-flex items-center gap-1 text-sm font-medium text-zinc-500 hover:text-zinc-900"><x-icon name="download" class="size-4" /> CSV</a>
            </div>
            @php $payTotal = max(1, collect($payments)->sum('total')); @endphp
            <div class="space-y-4">
                @foreach ($payments as $p)
                    <div>
                        <div class="mb-1 flex justify-between text-sm"><span>{{ \App\Models\Payment::METHODS[$p->method] }} <span class="text-zinc-500">· {{ $p->count }}</span></span><span class="font-medium tabular-nums">{{ money($p->total, 0) }} <span class="text-xs font-normal text-zinc-500">{{ round($p->total / $payTotal * 100) }}%</span></span></div>
                        <div class="h-2 rounded-full bg-zinc-100"><div class="h-2 rounded-full bg-brand-600" style="width: {{ $p->total / $payTotal * 100 }}%"></div></div>
                    </div>
                @endforeach
            </div>
            <div class="mt-6 border-t border-zinc-100 pt-4 text-sm text-zinc-500">Discounts given: <span class="font-medium text-zinc-900">{{ money($kpis['discounts']) }}</span></div>
        </div>
    </div>

    {{-- Win-back list --}}
    <div class="card mt-6 overflow-x-auto">
        <div class="px-6 pt-6 pb-4">
            <h2 class="font-semibold">Win-back list</h2>
            <p class="text-sm text-zinc-500">Regulars (3+ visits) who haven't been in for 60+ days and have nothing booked.</p>
        </div>
        <table class="table-base">
            <thead><tr><th>Client</th><th>Contact</th><th>Visits</th><th>Last visit</th></tr></thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($lapsed as $c)
                    <tr class="cursor-pointer hover:bg-zinc-50" onclick="location='{{ route('admin.customers.show', $c->id) }}'">
                        <td class="font-medium text-zinc-900">{{ $c->name }}</td><td class="text-zinc-500">{{ $c->phone }} {{ $c->email ? '· '.$c->email : '' }}</td><td>{{ $c->visits }}</td><td>{{ \Carbon\Carbon::parse($c->last_visit)->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-zinc-500">Nobody to win back. 🎉</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>

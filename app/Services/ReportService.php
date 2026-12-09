<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/**
 * Business reports. Every number is calculated in SQL (aggregates, CASE, joins,
 * derived tables) so pages stay fast even with years of bookings.
 * Revenue = paid invoices net of discounts (line items get their pro-rata share);
 * operational counts = bookings.
 */
class ReportService
{
    public function __construct(private CarbonImmutable $from, private CarbonImmutable $to)
    {
    }

    public static function range(?string $from, ?string $to): self
    {
        $to = $to ? CarbonImmutable::parse($to)->endOfDay() : CarbonImmutable::today()->endOfDay();
        $from = $from ? CarbonImmutable::parse($from)->startOfDay() : $to->subDays(29)->startOfDay();

        return new self($from, $to);
    }

    public function from(): CarbonImmutable
    {
        return $this->from;
    }

    public function to(): CarbonImmutable
    {
        return $this->to;
    }

    /** Same-length period right before the current one, for % change. */
    public function previous(): self
    {
        $days = $this->from->diffInDays($this->to->startOfDay()) + 1;

        return new self($this->from->subDays($days), $this->from->subSecond());
    }

    /** Headline numbers. */
    public function kpis(): array
    {
        $money = DB::table('invoices')
            ->where('status', 'paid')
            ->whereBetween('issued_at', [$this->from, $this->to])
            ->selectRaw('COALESCE(SUM(total), 0) AS revenue, COUNT(*) AS tickets, COALESCE(AVG(total), 0) AS avg_ticket, COALESCE(SUM(discount), 0) AS discounts')
            ->first();

        $ops = DB::table('bookings')
            ->whereBetween('start_at', [$this->from, $this->to])
            ->selectRaw("
                COUNT(*) AS total,
                SUM(status = 'completed') AS completed,
                SUM(status = 'no_show') AS no_shows,
                SUM(status = 'cancelled') AS cancelled,
                SUM(source = 'online') AS online
            ")->first();

        $finished = max(1, (int) $ops->completed + (int) $ops->no_shows);

        return [
            'revenue' => (float) $money->revenue,
            'tickets' => (int) $money->tickets,
            'avg_ticket' => (float) $money->avg_ticket,
            'discounts' => (float) $money->discounts,
            'bookings' => (int) $ops->total,
            'completed' => (int) $ops->completed,
            'no_show_rate' => round($ops->no_shows / $finished * 100, 1),
            'cancel_rate' => $ops->total ? round($ops->cancelled / $ops->total * 100, 1) : 0,
            'online_share' => $ops->total ? round($ops->online / $ops->total * 100, 1) : 0,
            'new_customers' => $this->newCustomerCount(),
            'utilization' => $this->overallUtilization(),
        ];
    }

    /** Revenue per day (or per month for long ranges), zero-filled. */
    public function revenueSeries(): array
    {
        $monthly = $this->from->diffInDays($this->to) > 92;
        $format = $monthly ? '%Y-%m' : '%Y-%m-%d';

        $rows = DB::table('invoices')
            ->where('status', 'paid')
            ->whereBetween('issued_at', [$this->from, $this->to])
            ->selectRaw("DATE_FORMAT(issued_at, '{$format}') AS bucket, SUM(total) AS revenue, COUNT(*) AS tickets")
            ->groupBy('bucket')->orderBy('bucket')
            ->get()->keyBy('bucket');

        $period = CarbonPeriod::create($this->from, $monthly ? '1 month' : '1 day', $this->to);
        $series = [];
        foreach ($period as $date) {
            $key = $date->format($monthly ? 'Y-m' : 'Y-m-d');
            $series[] = [
                'label' => $date->format($monthly ? 'M Y' : 'M j'),
                'revenue' => round((float) ($rows[$key]->revenue ?? 0), 2),
                'tickets' => (int) ($rows[$key]->tickets ?? 0),
            ];
        }

        return $series;
    }

    /** Best-selling services by revenue, from invoice lines. */
    public function topServices(int $limit = 8): array
    {
        return DB::table('invoice_items AS ii')
            ->join('invoices AS i', 'i.id', '=', 'ii.invoice_id')
            ->leftJoin('services AS s', 's.id', '=', 'ii.service_id')
            ->leftJoin('service_categories AS c', 'c.id', '=', 's.category_id')
            ->where('i.status', 'paid')
            ->whereBetween('i.issued_at', [$this->from, $this->to])
            ->selectRaw('ii.description AS service, c.name AS category, SUM(ii.qty) AS sold, ROUND(SUM(ii.line_total * (i.subtotal - i.discount) / NULLIF(i.subtotal, 0)), 2) AS revenue, ROUND(AVG(ii.unit_price), 2) AS avg_price')
            ->groupBy('ii.description', 'c.name')
            ->orderByDesc('revenue')
            ->limit($limit)->get()->all();
    }

    /**
     * Per-stylist performance: revenue, commission, bookings, no-shows,
     * average ticket and utilization (booked minutes / scheduled minutes).
     */
    public function staffPerformance(): array
    {
        $sales = DB::table('invoice_items AS ii')
            ->join('invoices AS i', 'i.id', '=', 'ii.invoice_id')
            ->where('i.status', 'paid')
            ->whereBetween('i.issued_at', [$this->from, $this->to])
            ->selectRaw('ii.staff_id, ROUND(SUM(ii.line_total * (i.subtotal - i.discount) / NULLIF(i.subtotal, 0)), 2) AS revenue, SUM(ii.commission_amount) AS commission, COUNT(DISTINCT i.id) AS tickets')
            ->groupBy('ii.staff_id');

        $ops = DB::table('bookings')
            ->whereBetween('start_at', [$this->from, $this->to])
            ->selectRaw("staff_id,
                SUM(status = 'completed') AS completed,
                SUM(status = 'no_show') AS no_shows,
                SUM(CASE WHEN status IN ('completed','confirmed','pending') THEN TIMESTAMPDIFF(MINUTE, start_at, end_at) ELSE 0 END) AS booked_minutes,
                COUNT(DISTINCT customer_id) AS unique_clients")
            ->groupBy('staff_id');

        $rows = DB::table('staff AS st')
            ->leftJoinSub($sales, 'sa', 'sa.staff_id', '=', 'st.id')
            ->leftJoinSub($ops, 'op', 'op.staff_id', '=', 'st.id')
            ->where('st.is_active', true)
            ->selectRaw('st.id, st.name, st.calendar_color, st.commission_rate,
                COALESCE(sa.revenue, 0) AS revenue, COALESCE(sa.commission, 0) AS commission, COALESCE(sa.tickets, 0) AS tickets,
                COALESCE(op.completed, 0) AS completed, COALESCE(op.no_shows, 0) AS no_shows,
                COALESCE(op.booked_minutes, 0) AS booked_minutes, COALESCE(op.unique_clients, 0) AS unique_clients')
            ->orderByDesc('revenue')
            ->get();

        $scheduled = $this->scheduledMinutes();
        foreach ($rows as $r) {
            $r->scheduled_minutes = $scheduled[$r->id] ?? 0;
            $r->utilization = $r->scheduled_minutes ? round($r->booked_minutes / $r->scheduled_minutes * 100, 1) : 0;
            $r->avg_ticket = $r->tickets ? round($r->revenue / $r->tickets, 2) : 0;
        }

        return $rows->all();
    }

    /** Payment totals per method. */
    public function paymentMethods(): array
    {
        return DB::table('payments AS p')
            ->join('invoices AS i', 'i.id', '=', 'p.invoice_id')
            ->where('i.status', '!=', 'void')
            ->whereBetween('p.paid_at', [$this->from, $this->to])
            ->selectRaw('p.method, COUNT(*) AS count, SUM(p.amount) AS total')
            ->groupBy('p.method')->orderByDesc('total')
            ->get()->all();
    }

    /** Bookings per weekday x hour, for the "busiest times" heatmap. */
    public function busyHeatmap(): array
    {
        $rows = DB::table('bookings')
            ->whereIn('status', ['completed', 'confirmed', 'pending', 'no_show'])
            ->whereBetween('start_at', [$this->from, $this->to])
            ->selectRaw('DAYOFWEEK(start_at) - 1 AS weekday, HOUR(start_at) AS hour, COUNT(*) AS total')
            ->groupBy('weekday', 'hour')
            ->get();

        $grid = [];
        foreach ($rows as $r) {
            $grid[$r->weekday][$r->hour] = (int) $r->total;
        }

        return $grid;
    }

    /**
     * New vs returning clients per month. "New" = first ever completed visit
     * falls in that month (derived table of each customer's first visit).
     */
    public function newVsReturning(): array
    {
        $firstVisit = DB::table('bookings')
            ->where('status', 'completed')
            ->selectRaw('customer_id, MIN(start_at) AS first_visit')
            ->groupBy('customer_id');

        return DB::table('bookings AS b')
            ->joinSub($firstVisit, 'f', 'f.customer_id', '=', 'b.customer_id')
            ->where('b.status', 'completed')
            ->whereBetween('b.start_at', [$this->from->startOfMonth(), $this->to])
            ->selectRaw("DATE_FORMAT(b.start_at, '%Y-%m') AS month,
                COUNT(DISTINCT CASE WHEN DATE_FORMAT(f.first_visit, '%Y-%m') = DATE_FORMAT(b.start_at, '%Y-%m') THEN b.customer_id END) AS new_clients,
                COUNT(DISTINCT CASE WHEN DATE_FORMAT(f.first_visit, '%Y-%m') < DATE_FORMAT(b.start_at, '%Y-%m') THEN b.customer_id END) AS returning_clients")
            ->groupBy('month')->orderBy('month')
            ->get()->all();
    }

    /** Clients who visited before but haven't been back in 60+ days: a win-back list. */
    public function lapsedClients(int $limit = 10): array
    {
        return DB::table('customers AS c')
            ->join('bookings AS b', 'b.customer_id', '=', 'c.id')
            ->where('b.status', 'completed')
            ->groupBy('c.id', 'c.name', 'c.phone', 'c.email')
            ->havingRaw('MAX(b.start_at) < ?', [now()->subDays(60)])
            ->havingRaw('COUNT(*) >= 3')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('bookings AS nb')
                ->whereColumn('nb.customer_id', 'c.id')->whereIn('nb.status', ['pending', 'confirmed'])->where('nb.start_at', '>', now()))
            ->selectRaw('c.id, c.name, c.phone, c.email, COUNT(*) AS visits, MAX(b.start_at) AS last_visit')
            ->orderByDesc('visits')
            ->limit($limit)->get()->all();
    }

    private function newCustomerCount(): int
    {
        return (int) DB::query()
            ->fromSub(DB::table('bookings')->where('status', 'completed')->selectRaw('customer_id, MIN(start_at) AS first_visit')->groupBy('customer_id'), 'f')
            ->whereBetween('first_visit', [$this->from, $this->to])
            ->count();
    }

    private function overallUtilization(): float
    {
        $rows = collect($this->staffPerformance());
        $scheduled = $rows->sum('scheduled_minutes');

        return $scheduled ? round($rows->sum('booked_minutes') / $scheduled * 100, 1) : 0;
    }

    /** Minutes each stylist was scheduled to work in the range (weekly schedule minus closures/time off is approximated by closures). */
    private function scheduledMinutes(): array
    {
        $schedules = DB::table('staff_schedules')
            ->selectRaw('staff_id, weekday, SUM(TIME_TO_SEC(TIMEDIFF(end_time, start_time)) / 60) AS minutes')
            ->groupBy('staff_id', 'weekday')->get();
        $closed = DB::table('business_hours')->where('is_closed', true)->pluck('weekday')->all();
        $holidays = DB::table('closures')->whereBetween('closure_date', [$this->from->toDateString(), $this->to->toDateString()])->pluck('closure_date')->all();

        $weekdayCounts = array_fill(0, 7, 0);
        $end = min($this->to, CarbonImmutable::now()->endOfDay());
        foreach (CarbonPeriod::create($this->from, '1 day', $end) as $day) {
            if (! in_array($day->toDateString(), $holidays) && ! in_array($day->dayOfWeek, $closed)) {
                $weekdayCounts[$day->dayOfWeek]++;
            }
        }

        $result = [];
        foreach ($schedules as $s) {
            $result[$s->staff_id] = ($result[$s->staff_id] ?? 0) + $s->minutes * $weekdayCounts[$s->weekday];
        }

        return $result;
    }
}

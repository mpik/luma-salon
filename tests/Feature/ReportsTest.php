<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ReportService;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\SalonSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SalonSeeder::class, DemoDataSeeder::class]);
    }

    public function test_report_revenue_matches_paid_invoices(): void
    {
        $report = ReportService::range(now()->subDays(29)->toDateString(), now()->toDateString());
        $expected = (float) DB::table('invoices')->where('status', 'paid')
            ->whereBetween('issued_at', [now()->subDays(29)->startOfDay(), now()->endOfDay()])->sum('total');

        $this->assertEqualsWithDelta($expected, $report->kpis()['revenue'], 0.01);
        $this->assertEqualsWithDelta($expected, array_sum(array_column($report->revenueSeries(), 'revenue')), 0.01);
        $this->assertEqualsWithDelta($expected, collect($report->staffPerformance())->sum('revenue'), 0.01);
    }

    public function test_demo_data_never_double_books_a_stylist(): void
    {
        $overlaps = DB::table('bookings AS a')
            ->join('bookings AS b', fn ($j) => $j->on('a.staff_id', '=', 'b.staff_id')->on('a.id', '<', 'b.id'))
            ->where('a.status', '!=', 'cancelled')->where('b.status', '!=', 'cancelled')
            ->whereColumn('a.start_at', '<', 'b.end_at')->whereColumn('a.end_at', '>', 'b.start_at')
            ->count();

        $this->assertSame(0, $overlaps);

        $duringTimeOff = DB::table('bookings AS b')
            ->join('staff_time_off AS t', fn ($j) => $j->on('t.staff_id', '=', 'b.staff_id')->on('b.start_at', '<', 't.end_at')->on('b.end_at', '>', 't.start_at'))
            ->where('b.status', '!=', 'cancelled')->count();
        $this->assertSame(0, $duringTimeOff);
    }

    public function test_owner_can_view_reports_and_download_csv(): void
    {
        $owner = User::where('role', 'owner')->first();

        $this->actingAs($owner)->get('/admin/reports')->assertOk()->assertSee('Stylist performance');
        $this->actingAs($owner)->get('/admin/reports?from=2026-01-01&to=2026-06-30')->assertOk();
        $csv = $this->actingAs($owner)->get('/admin/reports/export/staff')->assertOk()->streamedContent();
        $this->assertStringStartsWith('Stylist,Revenue,Commission', $csv);

        $this->actingAs(User::where('role', 'receptionist')->first())->get('/admin/reports')->assertForbidden();
    }

    public function test_demo_refresher_moves_data_forward_by_whole_weeks(): void
    {
        $before = DB::table('bookings')->max('start_at');
        $weekdayBefore = DB::table('bookings')->selectRaw('DAYOFWEEK(start_at) d')->orderBy('id')->value('d');
        \Carbon\Carbon::setTestNow(now()->addDays(16));

        $this->assertSame(14, app(\App\Services\DemoRefresher::class)->refresh());
        $this->assertSame(\Carbon\Carbon::parse($before)->addDays(14)->toDateTimeString(), DB::table('bookings')->max('start_at'));
        $this->assertSame($weekdayBefore, DB::table('bookings')->selectRaw('DAYOFWEEK(start_at) d')->orderBy('id')->value('d'));
        $this->assertSame(0, app(\App\Services\DemoRefresher::class)->refresh());
    }
}

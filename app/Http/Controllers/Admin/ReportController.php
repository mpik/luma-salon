<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $report = ReportService::range($request->query('from'), $request->query('to'));

        return view('admin.reports.index', [
            'report' => $report,
            'kpis' => $report->kpis(),
            'previous' => $report->previous()->kpis(),
            'revenue' => $report->revenueSeries(),
            'services' => $report->topServices(),
            'staff' => $report->staffPerformance(),
            'payments' => $report->paymentMethods(),
            'heatmap' => $report->busyHeatmap(),
            'clients' => $report->newVsReturning(),
            'lapsed' => $report->lapsedClients(),
        ]);
    }

    /** CSV export of any report table. */
    public function export(Request $request, string $type): StreamedResponse
    {
        $report = ReportService::range($request->query('from'), $request->query('to'));

        [$header, $rows] = match ($type) {
            'revenue' => [['Period', 'Revenue', 'Tickets'], array_map(fn ($r) => [$r['label'], $r['revenue'], $r['tickets']], $report->revenueSeries())],
            'services' => [['Service', 'Category', 'Sold', 'Revenue', 'Avg price'], array_map(fn ($r) => [$r->service, $r->category, $r->sold, $r->revenue, $r->avg_price], $report->topServices(100))],
            'staff' => [['Stylist', 'Revenue', 'Commission', 'Tickets', 'Avg ticket', 'Completed', 'No-shows', 'Utilization %'], array_map(fn ($r) => [$r->name, $r->revenue, $r->commission, $r->tickets, $r->avg_ticket, $r->completed, $r->no_shows, $r->utilization], $report->staffPerformance())],
            'payments' => [['Method', 'Payments', 'Total'], array_map(fn ($r) => [Payment::METHODS[$r->method], $r->count, $r->total], $report->paymentMethods())],
            default => abort(404),
        };

        $filename = "luma-{$type}-{$report->from()->format('Ymd')}-{$report->to()->format('Ymd')}.csv";

        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $header);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}

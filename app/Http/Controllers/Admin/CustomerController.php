<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));
        $sort = in_array($request->query('sort'), ['spent', 'visits', 'last_visit', 'name']) ? $request->query('sort') : 'last_visit';

        // Aggregate visits and spend per customer in SQL (no N+1 queries).
        $visits = DB::table('bookings')
            ->selectRaw("customer_id, SUM(status = 'completed') AS visits, MAX(CASE WHEN status = 'completed' THEN start_at END) AS last_visit, MIN(CASE WHEN start_at > NOW() AND status IN ('pending','confirmed') THEN start_at END) AS next_visit, SUM(status = 'no_show') AS no_shows")
            ->groupBy('customer_id');
        $spend = DB::table('invoices')->selectRaw('customer_id, SUM(total) AS spent')->where('status', 'paid')->groupBy('customer_id');

        $customers = Customer::query()
            ->select('customers.*', 'v.visits', 'v.last_visit', 'v.next_visit', 'v.no_shows', DB::raw('COALESCE(s.spent, 0) AS spent'))
            ->leftJoinSub($visits, 'v', 'v.customer_id', '=', 'customers.id')
            ->leftJoinSub($spend, 's', 's.customer_id', '=', 'customers.id')
            ->when($term, fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%$term%")->orWhere('phone', 'like', "%$term%")->orWhere('email', 'like', "%$term%")))
            ->when($sort === 'name', fn ($q) => $q->orderBy('name'), fn ($q) => $q->orderByRaw("$sort IS NULL, $sort DESC"))
            ->paginate(25)->withQueryString();

        return view('admin.customers.index', compact('customers', 'term', 'sort'));
    }

    public function show(Customer $customer): View
    {
        $customer->load(['bookings' => fn ($q) => $q->with(['items', 'staff', 'invoice'])->orderByDesc('start_at')]);

        $stats = DB::table('bookings')
            ->where('customer_id', $customer->id)
            ->selectRaw("SUM(status = 'completed') AS visits, SUM(status = 'no_show') AS no_shows, SUM(status = 'cancelled') AS cancellations, MIN(start_at) AS first_visit")
            ->first();
        $spent = $customer->invoices()->where('status', 'paid')->sum('total');

        $favorite = DB::table('booking_items')
            ->join('bookings', 'bookings.id', '=', 'booking_items.booking_id')
            ->where('bookings.customer_id', $customer->id)->where('bookings.status', 'completed')
            ->selectRaw('booking_items.service_name, COUNT(*) AS times')
            ->groupBy('booking_items.service_name')->orderByDesc('times')->first();

        return view('admin.customers.show', compact('customer', 'stats', 'spent', 'favorite'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30', Rule::unique('customers')->ignore($customer)],
            'email' => ['nullable', 'email', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $customer->update($data);
        AuditLog::record('update', $customer);

        return back()->with('success', 'Customer details saved.');
    }
}

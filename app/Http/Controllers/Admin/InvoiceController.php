<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $invoices = Invoice::with(['customer', 'payments'])
            ->when(in_array($status, ['unpaid', 'paid', 'void']), fn ($q) => $q->where('status', $status))
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($q) => $q->where('invoice_no', 'like', "%$t%")->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%$t%"))))
            ->orderByDesc('issued_at')->paginate(20)->withQueryString();

        $today = Payment::whereDate('paid_at', today())->selectRaw('method, SUM(amount) AS total')->groupBy('method')->pluck('total', 'method');

        return view('admin.invoices.index', compact('invoices', 'status', 'today'));
    }

    /** Checkout screen for a booking. */
    public function create(Booking $booking): View|RedirectResponse
    {
        if ($booking->invoice) {
            return redirect()->route('admin.invoices.show', $booking->invoice);
        }
        abort_if($booking->status === 'cancelled', 422, 'Cancelled bookings cannot be checked out.');

        return view('admin.invoices.create', [
            'booking' => $booking->load(['items', 'customer', 'staff']),
            'taxRate' => (float) Setting::get('tax_rate', 0),
        ]);
    }

    public function store(Request $request, Booking $booking): RedirectResponse
    {
        abort_if($booking->invoice()->exists(), 422, 'This booking already has an invoice.');

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:150'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.service_id' => ['nullable', 'integer'],
            'discount_type' => ['required', Rule::in(['amount', 'percent'])],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'payments' => ['array'],
            'payments.*.method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'payments.*.amount' => ['required', 'numeric', 'min:0.01'],
            'payments.*.reference' => ['nullable', 'string', 'max:100'],
        ]);

        $invoice = DB::transaction(function () use ($data, $booking, $request) {
            $booking->load('staff');
            $subtotal = collect($data['items'])->sum(fn ($i) => round($i['unit_price'] * $i['qty'], 2));
            $discountValue = (float) ($data['discount_value'] ?? 0);
            $discount = $data['discount_type'] === 'percent' ? round($subtotal * min($discountValue, 100) / 100, 2) : min($discountValue, $subtotal);
            $tax = round(($subtotal - $discount) * (float) Setting::get('tax_rate', 0) / 100, 2);
            $total = round($subtotal - $discount + $tax, 2);

            $paid = round(collect($data['payments'] ?? [])->sum('amount'), 2);
            if ($paid > $total + 0.001) {
                throw ValidationException::withMessages(['payments' => 'Payments ('.money($paid).') exceed the invoice total ('.money($total).').']);
            }

            $invoice = Invoice::create([
                'invoice_no' => $this->nextNumber(),
                'booking_id' => $booking->id,
                'customer_id' => $booking->customer_id,
                'subtotal' => $subtotal, 'discount' => $discount, 'tax' => $tax, 'total' => $total,
                'status' => abs($paid - $total) < 0.01 ? 'paid' : 'unpaid',
                'issued_at' => now(),
                'cashier_id' => $request->user()->id,
            ]);

            // Commission is earned on the discounted value, split pro-rata over the lines.
            $ratio = $subtotal > 0 ? ($subtotal - $discount) / $subtotal : 0;
            $rate = (float) $booking->staff->commission_rate;
            foreach ($data['items'] as $item) {
                $line = round($item['unit_price'] * $item['qty'], 2);
                $invoice->items()->create([
                    'service_id' => $item['service_id'] ?? null,
                    'staff_id' => $booking->staff_id,
                    'description' => $item['description'],
                    'qty' => $item['qty'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $line,
                    'commission_rate' => $rate,
                    'commission_amount' => round($line * $ratio * $rate / 100, 2),
                ]);
            }

            foreach ($data['payments'] ?? [] as $p) {
                $invoice->payments()->create($p + ['paid_at' => now()]);
            }

            if (in_array($booking->status, ['pending', 'confirmed'])) {
                $booking->update(['status' => 'completed']);
            }
            AuditLog::record('checkout', $invoice, ['total' => $total, 'paid' => $paid]);

            return $invoice;
        });

        return redirect()->route('admin.invoices.show', $invoice)->with('success', "Invoice {$invoice->invoice_no} created.");
    }

    public function show(Invoice $invoice): View
    {
        return view('admin.invoices.show', ['invoice' => $invoice->load(['items.staff', 'payments', 'customer', 'booking.staff', 'cashier'])]);
    }

    public function print(Invoice $invoice): View
    {
        return view('admin.invoices.print', ['invoice' => $invoice->load(['items', 'payments', 'customer', 'booking.staff'])]);
    }

    public function addPayment(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless($invoice->status === 'unpaid', 422);
        $balance = round($invoice->total - $invoice->payments()->sum('amount'), 2);
        $data = $request->validate([
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:'.$balance],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($invoice, $data, $balance) {
            $invoice->payments()->create($data + ['paid_at' => now()]);
            if (abs($balance - $data['amount']) < 0.01) {
                $invoice->update(['status' => 'paid']);
            }
            AuditLog::record('payment', $invoice, $data);
        });

        return back()->with('success', 'Payment recorded.');
    }

    public function void(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless($request->user()->isOwner(), 403);
        $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $invoice->update(['status' => 'void']);
        AuditLog::record('void', $invoice, ['reason' => $request->input('reason')]);

        return back()->with('success', 'Invoice voided.');
    }

    /** INV-YYYYMM-0001, sequence restarts each month. Row lock avoids duplicate numbers. */
    private function nextNumber(): string
    {
        $prefix = 'INV-'.now()->format('Ym').'-';
        $last = Invoice::where('invoice_no', 'like', $prefix.'%')->lockForUpdate()
            ->selectRaw("MAX(CAST(SUBSTRING_INDEX(invoice_no, '-', -1) AS UNSIGNED)) AS seq")->value('seq');
        $seq = ((int) $last) + 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}

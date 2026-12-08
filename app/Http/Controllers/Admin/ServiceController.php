<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        $categories = ServiceCategory::with(['services' => fn ($q) => $q->withCount('staff')])
            ->orderBy('sort_order')->get();

        return view('admin.services.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.services.form', [
            'service' => new Service(['is_active' => true, 'buffer_min' => 0, 'duration_min' => 60]),
            'categories' => ServiceCategory::orderBy('sort_order')->get(),
            'staff' => Staff::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $service = Service::create($this->validated($request));
        $service->staff()->sync($request->input('staff_ids', []));
        AuditLog::record('create', $service, ['name' => $service->name]);

        return redirect()->route('admin.services.index')->with('success', "Service \"{$service->name}\" created.");
    }

    public function edit(Service $service): View
    {
        return view('admin.services.form', [
            'service' => $service->load('staff'),
            'categories' => ServiceCategory::orderBy('sort_order')->get(),
            'staff' => Staff::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $before = $service->only(['price', 'duration_min', 'is_active']);
        $service->update($this->validated($request));
        $service->staff()->sync($request->input('staff_ids', []));
        AuditLog::record('update', $service, ['before' => $before, 'after' => $service->only(array_keys($before))]);

        return redirect()->route('admin.services.index')->with('success', "Service \"{$service->name}\" updated.");
    }

    public function destroy(Service $service): RedirectResponse
    {
        // Services used in past bookings are deactivated instead of deleted to keep history intact.
        if ($service->hasBookings()) {
            $service->update(['is_active' => false]);
            AuditLog::record('deactivate', $service);

            return back()->with('success', "\"{$service->name}\" has booking history, so it was deactivated instead of deleted.");
        }

        $service->delete();
        AuditLog::record('delete', $service, ['name' => $service->name]);

        return back()->with('success', "Service \"{$service->name}\" deleted.");
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:service_categories,name']]);
        ServiceCategory::create($data + ['sort_order' => ServiceCategory::max('sort_order') + 1]);

        return back()->with('success', 'Category added.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'duration_min' => ['required', 'integer', 'min:5', 'max:600'],
            'buffer_min' => ['required', 'integer', 'min:0', 'max:120'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999'],
            'staff_ids' => ['array'],
            'staff_ids.*' => ['exists:staff,id'],
        ]);
        unset($data['staff_ids']);

        return $data + ['is_active' => $request->boolean('is_active')];
    }
}

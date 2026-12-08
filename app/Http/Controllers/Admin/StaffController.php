<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BusinessHour;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Staff;
use App\Models\StaffTimeOff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        $staff = Staff::withCount(['services', 'bookings as upcoming_bookings_count' => fn ($q) => $q
            ->where('start_at', '>=', now())->whereIn('status', ['pending', 'confirmed'])])
            ->with(['schedules', 'user'])
            ->orderBy('sort_order')->get();

        return view('admin.staff.index', compact('staff'));
    }

    public function create(): View
    {
        return $this->form(new Staff(['is_active' => true, 'is_bookable' => true, 'calendar_color' => '#6366F1', 'commission_rate' => 35]));
    }

    public function store(Request $request): RedirectResponse
    {
        $staff = DB::transaction(function () use ($request) {
            $staff = Staff::create($this->validated($request));
            $this->saveRelations($staff, $request);

            return $staff;
        });
        AuditLog::record('create', $staff, ['name' => $staff->name]);

        return redirect()->route('admin.staff.edit', $staff)->with('success', "{$staff->name} added to the team.");
    }

    public function edit(Staff $staff): View
    {
        return $this->form($staff->load(['services', 'schedules', 'timeOff' => fn ($q) => $q->where('end_at', '>=', now())->orderBy('start_at')]));
    }

    public function update(Request $request, Staff $staff): RedirectResponse
    {
        DB::transaction(function () use ($request, $staff) {
            $staff->update($this->validated($request));
            $this->saveRelations($staff, $request);
        });
        AuditLog::record('update', $staff, ['name' => $staff->name]);

        return back()->with('success', 'Staff profile and schedule saved.');
    }

    public function storeTimeOff(Request $request, Staff $staff): RedirectResponse
    {
        $data = $request->validate([
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'reason' => ['nullable', 'string', 'max:150'],
        ]);

        // Warn when the leave overlaps bookings that are already confirmed.
        $clashes = $staff->bookings()
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('start_at', '<', $data['end_at'])
            ->where('end_at', '>', $data['start_at'])
            ->count();

        $staff->timeOff()->create($data);
        AuditLog::record('time_off', $staff, $data);

        $msg = 'Time off added.';
        if ($clashes) {
            return back()->with('error', "Time off added, but {$clashes} existing booking(s) fall inside it. Please reschedule them from the calendar.");
        }

        return back()->with('success', $msg);
    }

    public function destroyTimeOff(Staff $staff, StaffTimeOff $timeOff): RedirectResponse
    {
        abort_unless($timeOff->staff_id === $staff->id, 404);
        $timeOff->delete();

        return back()->with('success', 'Time off removed.');
    }

    private function form(Staff $staff): View
    {
        return view('admin.staff.form', [
            'member' => $staff,
            'categories' => ServiceCategory::with(['services' => fn ($q) => $q->active()])->orderBy('sort_order')->get(),
            'hours' => BusinessHour::orderBy('weekday')->get()->keyBy('weekday'),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'title' => ['nullable', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'calendar_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'service_ids' => ['array'],
            'service_ids.*' => ['exists:services,id'],
            'schedule' => ['array'],
            'schedule.*.enabled' => ['nullable'],
            'schedule.*.start' => ['nullable', 'date_format:H:i'],
            'schedule.*.end' => ['nullable', 'date_format:H:i'],
        ]);

        foreach ($request->input('schedule', []) as $day => $row) {
            if (! empty($row['enabled']) && (empty($row['start']) || empty($row['end']) || $row['end'] <= $row['start'])) {
                throw ValidationException::withMessages([
                    "schedule.$day.end" => BusinessHour::DAYS[$day].': end time must be after start time.',
                ]);
            }
        }

        return collect($data)->only(['name', 'title', 'bio', 'calendar_color', 'commission_rate'])->all() + [
            'is_active' => $request->boolean('is_active'),
            'is_bookable' => $request->boolean('is_bookable'),
        ];
    }

    private function saveRelations(Staff $staff, Request $request): void
    {
        $staff->services()->sync($request->input('service_ids', []));

        $staff->schedules()->delete();
        foreach ($request->input('schedule', []) as $day => $row) {
            if (! empty($row['enabled'])) {
                $staff->schedules()->create(['weekday' => $day, 'start_time' => $row['start'], 'end_time' => $row['end']]);
            }
        }
    }
}

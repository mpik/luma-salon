<?php

namespace App\Http\Controllers;

use App\Models\Staff;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON endpoints used by the booking wizard (public site and admin).
 */
class AvailabilityController extends Controller
{
    public function __construct(private AvailabilityService $availability)
    {
    }

    /** Stylists who can perform every selected service. */
    public function staff(Request $request): JsonResponse
    {
        $data = $request->validate(['services' => ['required', 'array', 'max:5'], 'services.*' => ['integer']]);

        return response()->json($this->availability->eligibleStaff($data['services'])
            ->map(fn (Staff $s) => ['id' => $s->id, 'name' => $s->name, 'title' => $s->title, 'initials' => $s->initials(), 'color' => $s->calendar_color, 'photo' => $s->photo_path && file_exists(public_path($s->photo_path)) ? asset($s->photo_path) : null])
            ->values());
    }

    /** Which of the next N days have at least one free slot. */
    public function dates(Request $request): JsonResponse
    {
        $data = $request->validate([
            'services' => ['required', 'array', 'max:5'], 'services.*' => ['integer'],
            'staff' => ['nullable', 'integer'],
            'from' => ['required', 'date'],
            'days' => ['nullable', 'integer', 'min:1', 'max:42'],
        ]);

        return response()->json($this->availability->availableDates($data['from'], $data['days'] ?? 35, $data['services'], $data['staff'] ?? null));
    }

    /** Free start times for one day. Admin users may ignore the minimum-notice rule (walk-ins). */
    public function slots(Request $request): JsonResponse
    {
        $data = $request->validate([
            'services' => ['required', 'array', 'max:5'], 'services.*' => ['integer'],
            'staff' => ['nullable', 'integer'],
            'date' => ['required', 'date'],
            'ignore' => ['nullable', 'integer'],
        ]);
        $isStaff = $request->user() !== null;

        $slots = $this->availability->slotsForDate($data['date'], $data['services'], $data['staff'] ?? null, $isStaff ? ($data['ignore'] ?? null) : null, ! $isStaff);

        return response()->json(collect($slots)->map(fn ($ids, $time) => ['time' => $time, 'label' => date('g:i A', strtotime($time)), 'staff' => $ids])->values());
    }
}

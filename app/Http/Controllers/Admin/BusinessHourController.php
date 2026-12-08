<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BusinessHour;
use App\Models\Holiday;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BusinessHourController extends Controller
{
    public function edit(): View
    {
        return view('admin.hours.edit', [
            'hours' => BusinessHour::orderBy('weekday')->get()->keyBy('weekday'),
            'holidays' => Holiday::where('closure_date', '>=', today())->orderBy('closure_date')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'hours' => ['required', 'array', 'size:7'],
            'hours.*.open' => ['nullable', 'date_format:H:i'],
            'hours.*.close' => ['nullable', 'date_format:H:i'],
        ]);

        foreach ($request->input('hours') as $day => $row) {
            $closed = empty($row['is_open']);
            if (! $closed && (empty($row['open']) || empty($row['close']) || $row['close'] <= $row['open'])) {
                throw ValidationException::withMessages(["hours.$day.close" => BusinessHour::DAYS[$day].': closing time must be after opening time.']);
            }
            BusinessHour::updateOrCreate(['weekday' => $day], [
                'is_closed' => $closed,
                'open_time' => $closed ? null : $row['open'],
                'close_time' => $closed ? null : $row['close'],
            ]);
        }
        AuditLog::record('update', 'BusinessHours');

        return back()->with('success', 'Opening hours saved.');
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'closure_date' => ['required', 'date', 'after_or_equal:today', 'unique:closures,closure_date'],
            'reason' => ['nullable', 'string', 'max:150'],
        ]);
        Holiday::create($data);

        return back()->with('success', 'Closure day added. Online booking is blocked on that date.');
    }

    public function destroyHoliday(Holiday $holiday): RedirectResponse
    {
        $holiday->delete();

        return back()->with('success', 'Closure day removed.');
    }
}

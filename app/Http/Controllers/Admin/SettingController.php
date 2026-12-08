<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'salon_name' => ['required', 'string', 'max:100'],
            'tagline' => ['nullable', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:200'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email'],
            'currency_symbol' => ['required', 'string', 'max:5'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'slot_interval_min' => ['required', 'in:10,15,20,30,60'],
            'min_lead_time_min' => ['required', 'integer', 'min:0', 'max:2880'],
            'max_advance_days' => ['required', 'integer', 'min:1', 'max:365'],
            'cancel_limit_hours' => ['required', 'integer', 'min:0', 'max:168'],
        ]);
        $data['auto_confirm'] = $request->boolean('auto_confirm') ? '1' : '0';

        Setting::put($data);
        AuditLog::record('update', 'Settings');

        return back()->with('success', 'Settings saved.');
    }
}

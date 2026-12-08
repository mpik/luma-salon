<?php

namespace Database\Seeders;

use App\Models\BusinessHour;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Setting;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Base configuration for the demo salon: settings, opening hours,
 * service menu, staff with weekly schedules, and login accounts.
 */
class SalonSeeder extends Seeder
{
    public function run(): void
    {
        Setting::put(Setting::DEFAULTS);

        // Opening hours: Tue-Sat 9-19, Sun 10-16, closed Monday
        $hours = [
            0 => ['10:00', '16:00'], 1 => null, 2 => ['09:00', '19:00'], 3 => ['09:00', '19:00'],
            4 => ['09:00', '20:00'], 5 => ['09:00', '20:00'], 6 => ['09:00', '18:00'],
        ];
        foreach ($hours as $day => $range) {
            BusinessHour::updateOrCreate(['weekday' => $day], [
                'open_time' => $range[0] ?? null,
                'close_time' => $range[1] ?? null,
                'is_closed' => $range === null,
            ]);
        }

        // Service menu
        $menu = [
            'Hair' => [
                ["Women's Haircut & Style", 60, 10, 65, 'Consultation, wash, precision cut and blow-dry finish.'],
                ["Men's Haircut", 30, 5, 35, 'Classic or modern cut, wash and style.'],
                ['Blowout', 45, 5, 45, 'Wash and voluminous blow-dry styling.'],
                ['Full Color', 120, 15, 140, 'Single-process all-over color with gloss.'],
                ['Balayage', 180, 15, 220, 'Hand-painted, natural-looking highlights. Includes toner.'],
                ['Keratin Treatment', 150, 15, 250, 'Smoothing treatment that removes frizz for up to 4 months.'],
            ],
            'Nails' => [
                ['Classic Manicure', 30, 5, 30, 'Shape, cuticle care, hand massage and polish.'],
                ['Gel Manicure', 45, 5, 45, 'Long-lasting gel polish, chip-free for 2-3 weeks.'],
                ['Spa Pedicure', 60, 10, 55, 'Soak, exfoliation, massage and polish.'],
            ],
            'Skin & Spa' => [
                ['Signature Facial', 60, 10, 95, 'Deep cleanse, exfoliation, mask and hydration.'],
                ['Brow Shaping & Tint', 30, 5, 35, 'Wax shaping plus tint for fuller-looking brows.'],
                ['Relaxing Massage', 60, 10, 90, 'Full-body Swedish massage to melt away tension.'],
            ],
        ];
        $services = [];
        foreach (array_keys($menu) as $i => $categoryName) {
            $category = ServiceCategory::updateOrCreate(['name' => $categoryName], ['sort_order' => $i]);
            foreach ($menu[$categoryName] as $j => [$name, $duration, $buffer, $price, $desc]) {
                $services[$categoryName][] = Service::updateOrCreate(['name' => $name], [
                    'category_id' => $category->id, 'duration_min' => $duration, 'buffer_min' => $buffer,
                    'price' => $price, 'description' => $desc, 'sort_order' => $j,
                ])->id;
            }
        }

        // Staff: [name, title, color, commission %, categories, schedule (weekday => [start, end])]
        $team = [
            ['Maya Chen', 'Senior Stylist & Colorist', '#C54234', 40, ['Hair'], [2 => ['09:00', '17:00'], 3 => ['09:00', '17:00'], 4 => ['11:00', '20:00'], 5 => ['11:00', '20:00'], 6 => ['09:00', '18:00']]],
            ['Jordan Reyes', 'Stylist', '#2563EB', 35, ['Hair'], [0 => ['10:00', '16:00'], 2 => ['11:00', '19:00'], 3 => ['11:00', '19:00'], 5 => ['09:00', '17:00'], 6 => ['09:00', '18:00']]],
            ['Aisha Brooks', 'Nail Artist', '#DB2777', 35, ['Nails'], [2 => ['09:00', '17:00'], 3 => ['09:00', '17:00'], 4 => ['09:00', '17:00'], 5 => ['12:00', '20:00'], 6 => ['09:00', '18:00']]],
            ['Sofia Martins', 'Esthetician & Massage Therapist', '#059669', 40, ['Skin & Spa', 'Nails'], [0 => ['10:00', '16:00'], 3 => ['09:00', '19:00'], 4 => ['12:00', '20:00'], 5 => ['12:00', '20:00'], 6 => ['09:00', '15:00']]],
            ['Leo Park', 'Junior Stylist', '#D97706', 30, ['Hair'], [0 => ['10:00', '16:00'], 2 => ['09:00', '19:00'], 4 => ['09:00', '17:00'], 6 => ['09:00', '18:00']]],
        ];
        foreach ($team as $i => [$name, $title, $color, $commission, $categories, $schedule]) {
            $staff = Staff::updateOrCreate(['name' => $name], [
                'title' => $title, 'calendar_color' => $color, 'commission_rate' => $commission, 'sort_order' => $i,
                'photo_path' => 'images/staff/'.\Illuminate\Support\Str::slug(\Illuminate\Support\Str::before($name, ' ')).'.jpg',
                'bio' => "{$title} at Luma with a passion for helping every guest leave feeling their best.",
            ]);
            $staff->services()->sync(collect($categories)->flatMap(fn ($c) => $services[$c])->all());
            // Junior stylist does not do balayage / keratin yet
            if ($name === 'Leo Park') {
                $staff->services()->detach(Service::whereIn('name', ['Balayage', 'Keratin Treatment'])->pluck('id'));
            }
            $staff->schedules()->delete();
            foreach ($schedule as $day => [$start, $end]) {
                $staff->schedules()->create(['weekday' => $day, 'start_time' => $start, 'end_time' => $end]);
            }
        }

        // Login accounts (password: "password")
        $accounts = [
            ['Olivia Grant', 'owner@lumasalon.test', 'owner', null],
            ['Nina Lopez', 'frontdesk@lumasalon.test', 'receptionist', null],
            ['Maya Chen', 'maya@lumasalon.test', 'stylist', 'Maya Chen'],
            ['Jordan Reyes', 'jordan@lumasalon.test', 'stylist', 'Jordan Reyes'],
        ];
        foreach ($accounts as [$name, $email, $role, $staffName]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $name, 'role' => $role, 'password' => 'password',
                'staff_id' => $staffName ? Staff::where('name', $staffName)->value('id') : null,
            ]);
        }
    }
}

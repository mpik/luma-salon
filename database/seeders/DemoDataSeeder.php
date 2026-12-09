<?php

namespace Database\Seeders;

use App\Models\BusinessHour;
use App\Models\Staff;
use App\Models\Testimonial;
use App\Models\User;
use Carbon\CarbonImmutable;
use Faker\Factory as Faker;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Realistic history so the calendar, customers and reports look alive:
 * ~6 months of past appointments (with invoices & payments) and 2 weeks of upcoming ones.
 * Bookings are generated per stylist, back to back, so they never overlap.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create('en_US');
        $faker->seed(2026);
        mt_srand(2026);

        // Customers: a loyal core that comes back often + many occasional visitors
        $customerIds = [];
        for ($i = 0; $i < 420; $i++) {
            $created = CarbonImmutable::now()->subDays(mt_rand(1, 400));
            $customerIds[] = DB::table('customers')->insertGetId([
                'name' => $faker->firstName(mt_rand(0, 100) < 78 ? 'female' : 'male').' '.$faker->lastName(),
                'phone' => '(718) 555-'.str_pad((string) (1000 + $i), 4, '0', STR_PAD_LEFT),
                'email' => mt_rand(0, 100) < 85 ? Str::lower($faker->unique()->userName()).'@example.com' : null,
                'notes' => mt_rand(0, 100) < 8 ? $faker->randomElement(['Sensitive scalp', 'Prefers quiet appointments', 'Allergic to latex', 'Likes a strong coffee', 'Always runs 5 min late']) : null,
                'created_at' => $created, 'updated_at' => $created,
            ]);
        }
        $loyal = array_slice($customerIds, 0, 170);

        $staff = Staff::with(['schedules', 'services'])->get();
        $cashier = User::where('role', 'receptionist')->value('id');
        $hours = BusinessHour::all()->keyBy('weekday');
        $start = CarbonImmutable::today()->subDays(395);
        $end = CarbonImmutable::today()->addDays(14);
        $invoiceSeq = [];

        // Upcoming vacation for Sofia; no appointments are generated inside it.
        $vacation = [CarbonImmutable::today()->addDays(9), CarbonImmutable::today()->addDays(11)];
        $sofia = $staff->firstWhere('name', 'Sofia Martins');
        $sofia?->timeOff()->create(['start_at' => $vacation[0]->setTime(9, 0), 'end_at' => $vacation[1]->setTime(21, 0), 'reason' => 'Vacation']);

        for ($day = $start; $day->lte($end); $day = $day->addDay()) {
            $h = $hours[$day->dayOfWeek];
            if ($h->is_closed) {
                continue;
            }
            $isPast = $day->lt(CarbonImmutable::today());
            $isToday = $day->isToday();
            // Busier on Fri/Sat and in December, quieter further in the future
            $fill = match (true) {
                in_array($day->dayOfWeek, [5, 6]) => 0.86,
                $day->dayOfWeek === 0 => 0.62,
                default => 0.7,
            };
            if ($day->month === 12) $fill += 0.06;
            if (! $isPast && ! $isToday) $fill -= 0.25 + 0.02 * $day->diffInDays(CarbonImmutable::today());
            $fill += ($day->diffInDays($start) / 395) * 0.12; // business is growing

            foreach ($staff as $member) {
                $shift = $member->schedules->firstWhere('weekday', $day->dayOfWeek);
                if (! $shift || ($member->is($sofia) && $day->betweenIncluded($vacation[0], $vacation[1]))) {
                    continue;
                }
                $cursor = $day->setTimeFromTimeString(max($shift->start_time, $h->open_time));
                $shiftEnd = $day->setTimeFromTimeString(min($shift->end_time, $h->close_time));

                while (true) {
                    $cursor = $cursor->addMinutes(15 * mt_rand(0, 2));
                    $services = $this->pickServices($member);
                    $length = $services->sum(fn ($s) => $s->duration_min + $s->buffer_min);
                    $finish = $cursor->addMinutes($length);
                    if ($finish->gt($shiftEnd)) {
                        break;
                    }
                    if (mt_rand(0, 100) / 100 > $fill) {
                        $cursor = $cursor->addMinutes(30);
                        continue;
                    }

                    $customerId = mt_rand(0, 100) < 45 ? $loyal[array_rand($loyal)] : $customerIds[array_rand($customerIds)];
                    $roll = mt_rand(1, 100);
                    $status = $isPast
                        ? ($roll <= 6 ? 'no_show' : ($roll <= 13 ? 'cancelled' : 'completed'))
                        : ($isToday && $finish->lt(now()) ? 'completed' : ($roll <= 5 ? 'cancelled' : ($roll <= 10 ? 'pending' : 'confirmed')));
                    $source = $faker->randomElement(['online', 'online', 'online', 'online', 'phone', 'phone', 'walk_in']);
                    if ($source === 'walk_in' && $cursor->isFuture()) {
                        $source = 'phone';
                    }
                    $created = $source === 'walk_in' ? $cursor->subMinutes(mt_rand(5, 20)) : $cursor->subDays(mt_rand(0, 21))->subHours(mt_rand(1, 10));
                    if ($created->isFuture()) {
                        $created = CarbonImmutable::now()->subHours(mt_rand(1, 48));
                    }

                    $bookingId = DB::table('bookings')->insertGetId([
                        'booking_code' => strtoupper(Str::random(8)),
                        'customer_id' => $customerId, 'staff_id' => $member->id,
                        'start_at' => $cursor, 'end_at' => $finish,
                        'status' => $status, 'source' => $source,
                        'manage_token' => Str::random(64),
                        'cancel_reason' => $status === 'cancelled' ? $faker->randomElement(['Feeling unwell', 'Schedule conflict', 'Travelling', null]) : null,
                        'cancelled_at' => $status === 'cancelled' ? $cursor->subDays(1) : null,
                        'created_by' => $source === 'online' ? null : $cashier,
                        'created_at' => $created, 'updated_at' => $created,
                    ]);
                    DB::table('booking_items')->insert($services->map(fn ($s) => [
                        'booking_id' => $bookingId, 'service_id' => $s->id, 'service_name' => $s->name,
                        'duration_min' => $s->duration_min, 'price' => $s->price,
                    ])->all());

                    if ($status === 'completed') {
                        $this->invoice($bookingId, $customerId, $member, $services, $finish, $cashier, $invoiceSeq);
                    }

                    $cursor = $status === 'cancelled' ? $cursor : $finish;
                }
            }
        }

        $this->testimonials();
        \App\Models\Setting::put(['demo_anchor_date' => CarbonImmutable::today()->toDateString()]);
    }

    private function pickServices(Staff $member)
    {
        $pool = $member->services->where('is_active', true)->values();
        // Weight popular, shorter services higher
        $weighted = $pool->flatMap(fn ($s) => array_fill(0, max(1, (int) round(240 / $s->duration_min)), $s));
        $first = $weighted->random();
        $picked = collect([$first]);
        if (mt_rand(1, 100) <= 18) {
            $extra = $pool->where('id', '!=', $first->id)->where('duration_min', '<=', 45)->values();
            if ($extra->isNotEmpty()) {
                $picked->push($extra->random());
            }
        }

        return $picked;
    }

    private function invoice(int $bookingId, int $customerId, Staff $member, $services, CarbonImmutable $at, int $cashier, array &$seq): void
    {
        $subtotal = (float) $services->sum('price');
        $discount = mt_rand(1, 100) <= 12 ? round($subtotal * 0.1, 2) : 0.0;
        $tip = 0;
        $total = round($subtotal - $discount, 2);
        $ym = $at->format('Ym');
        $seq[$ym] = ($seq[$ym] ?? 0) + 1;

        $invoiceId = DB::table('invoices')->insertGetId([
            'invoice_no' => 'INV-'.$ym.'-'.str_pad((string) $seq[$ym], 4, '0', STR_PAD_LEFT),
            'booking_id' => $bookingId, 'customer_id' => $customerId,
            'subtotal' => $subtotal, 'discount' => $discount, 'tax' => 0, 'total' => $total,
            'status' => 'paid', 'issued_at' => $at, 'cashier_id' => $cashier,
            'created_at' => $at, 'updated_at' => $at,
        ]);
        $ratio = $subtotal > 0 ? ($subtotal - $discount) / $subtotal : 0;
        DB::table('invoice_items')->insert($services->map(fn ($s) => [
            'invoice_id' => $invoiceId, 'service_id' => $s->id, 'staff_id' => $member->id,
            'description' => $s->name, 'qty' => 1, 'unit_price' => $s->price, 'line_total' => $s->price,
            'commission_rate' => $member->commission_rate,
            'commission_amount' => round($s->price * $ratio * $member->commission_rate / 100, 2),
        ])->all());

        $method = ['card', 'card', 'card', 'card', 'cash', 'cash', 'e_wallet', 'bank_transfer'][mt_rand(0, 7)];
        DB::table('payments')->insert(['invoice_id' => $invoiceId, 'method' => $method, 'amount' => $total, 'paid_at' => $at, 'created_at' => $at, 'updated_at' => $at]);
    }

    private function testimonials(): void
    {
        $quotes = [
            ['Rachel M.', 5, 'Maya is a genius with color. My balayage looks so natural and I get compliments every single day.'],
            ['Daniel K.', 5, 'Booked online in under a minute, got a reminder the day before, and Jordan gave me the best cut I have had in years.'],
            ['Priya S.', 5, 'The spa pedicure is pure bliss. Aisha is so detailed and the salon is spotless.'],
            ['Hannah L.', 4, 'Lovely atmosphere and friendly team. Sofia\'s facial left my skin glowing for days.'],
            ['Marcus T.', 5, 'Easy to reschedule from the email link when my meeting moved. Great service as always.'],
            ['Emily R.', 5, 'My go-to salon in Brooklyn. Keratin treatment was worth every penny, zero frizz for months.'],
        ];
        foreach ($quotes as [$name, $rating, $content]) {
            Testimonial::create(['display_name' => $name, 'rating' => $rating, 'content' => $content, 'is_published' => true]);
        }
    }
}

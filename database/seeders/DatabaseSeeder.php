<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SalonSeeder::class);

        // Demo history for the portfolio site. Skip for a real salon: php artisan db:seed --class=SalonSeeder
        if (config('salon.demo_mode')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SalonSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SalonSeeder::class);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_staff_can_log_in_and_inactive_accounts_cannot(): void
    {
        $this->post('/login', ['email' => 'owner@lumasalon.test', 'password' => 'password'])->assertRedirect('/admin');
        $this->post('/logout');

        User::where('email', 'frontdesk@lumasalon.test')->update(['is_active' => false]);
        $this->post('/login', ['email' => 'frontdesk@lumasalon.test', 'password' => 'password'])->assertSessionHasErrors('email');
    }

    public function test_only_owner_can_open_setup_pages(): void
    {
        $owner = User::where('role', 'owner')->first();
        $receptionist = User::where('role', 'receptionist')->first();
        $stylist = User::where('role', 'stylist')->first();

        foreach (['/admin/services', '/admin/staff', '/admin/settings', '/admin/users', '/admin/opening-hours'] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
            $this->actingAs($receptionist)->get($url)->assertForbidden();
            $this->actingAs($stylist)->get($url)->assertForbidden();
        }
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('phone', 30)->unique();
            $table->string('email', 150)->nullable()->index();
            $table->text('notes')->nullable(); // allergies, preferences
            $table->timestamps();
        });

        // One booking = one customer + one staff + one continuous time block
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->char('booking_code', 8)->unique();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('staff_id')->constrained('staff');
            $table->dateTime('start_at');
            $table->dateTime('end_at'); // start + sum(duration + buffer)
            $table->enum('status', ['pending', 'confirmed', 'completed', 'no_show', 'cancelled'])->default('confirmed');
            $table->enum('source', ['online', 'walk_in', 'phone'])->default('online');
            $table->string('customer_note', 500)->nullable();
            $table->char('manage_token', 64)->unique(); // secret link for self reschedule / cancel
            $table->string('cancel_reason')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['staff_id', 'start_at', 'end_at']); // overlap check
            $table->index(['start_at', 'status']);             // calendar & reports
        });

        // Services inside a booking (name/price/duration snapshot at booking time)
        Schema::create('booking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained();
            $table->string('service_name', 120);
            $table->unsignedSmallInteger('duration_min');
            $table->decimal('price', 12, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_items');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('customers');
    }
};

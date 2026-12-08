<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Salon profile & app config (name, address, slot interval, cancel limit, ...)
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Weekly opening hours, 0 = Sunday ... 6 = Saturday
        Schema::create('business_hours', function (Blueprint $table) {
            $table->unsignedTinyInteger('weekday')->primary();
            $table->time('open_time')->nullable();
            $table->time('close_time')->nullable();
            $table->boolean('is_closed')->default(false);
        });

        // Public holidays / special closing days
        Schema::create('closures', function (Blueprint $table) {
            $table->id();
            $table->date('closure_date')->unique();
            $table->string('reason', 150)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('closures');
        Schema::dropIfExists('business_hours');
        Schema::dropIfExists('settings');
    }
};

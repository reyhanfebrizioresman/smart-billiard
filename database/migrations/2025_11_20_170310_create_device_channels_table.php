<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('device_channels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('devices')->onDelete('cascade');
            $table->integer('channel_number');
            $table->integer('gpio_pin');
            $table->string('type')->default('LIGHT'); // LIGHT, BUZZER, WARNING_LIGHT
            $table->foreignId('table_id')->nullable()->constrained('tables')->onDelete('set null');
            $table->string('logic_mode')->default('HIGH_ON'); // HIGH_ON, LOW_ON
            $table->boolean('is_active')->default(true);
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_channels');
    }
};

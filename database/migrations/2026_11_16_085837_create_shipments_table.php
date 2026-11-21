<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_number')->unique(); // e.g. CT-2026-00001
            $table->foreignId('scenario_config_id')->constrained('scenario_configs');
            $table->foreignId('customer_id')->constrained('users');
            $table->foreignId('carrier_id')->constrained('carriers');
            $table->foreignId('origin_location_id')->constrained('locations');
            $table->foreignId('destination_location_id')->constrained('locations');
            $table->string('cargo_type'); // e.g. Electronics, Textiles, Food
            $table->decimal('weight_kg', 10, 2);
            $table->decimal('volume_cbm', 10, 3)->nullable();
            $table->enum('status', [
                'CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'
            ])->default('CREATED');
            $table->datetime('expected_departure');
            $table->datetime('expected_arrival');
            $table->datetime('estimated_arrival')->nullable();
            $table->datetime('actual_arrival')->nullable();
            $table->boolean('is_delayed')->default(false);
            $table->integer('delay_duration_minutes')->default(0);
            $table->enum('delay_severity', ['LOW', 'MEDIUM', 'HIGH'])->nullable();
            $table->text('delay_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes(); // untuk hapus aman tanpa hilang dari database

            // Index untuk pencarian cepat
            $table->index('status');
            $table->index('is_delayed');
            $table->index('customer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
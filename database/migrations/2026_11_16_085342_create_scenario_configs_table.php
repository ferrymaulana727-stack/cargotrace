<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scenario_configs', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // GROUP_A, GROUP_B, GROUP_C
            $table->string('name');
            $table->string('route_description');
            $table->integer('delay_threshold_hours');
            $table->string('primary_exception_type');
            $table->string('kpi_metric_name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scenario_configs');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // e.g. ID-JKT, NL-AMS, DE-HAM
            $table->string('name');
            $table->string('city');
            $table->string('country');
            $table->string('country_code', 3); // e.g. IDN, NLD, DEU
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->enum('type', ['PORT', 'AIRPORT', 'WAREHOUSE', 'CUSTOMS', 'HUB']);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
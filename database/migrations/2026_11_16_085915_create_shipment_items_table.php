<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->onDelete('cascade');
            $table->string('item_name');
            $table->string('description')->nullable();
            $table->integer('quantity')->default(1);
            $table->decimal('weight_kg', 10, 2)->nullable();
            $table->string('hs_code')->nullable(); // Harmonized System code (kode bea cukai)
            $table->decimal('declared_value', 15, 2)->nullable();
            $table->string('currency', 3)->default('USD');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_items');
    }
};
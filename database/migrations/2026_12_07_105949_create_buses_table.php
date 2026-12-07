<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('registration_number', 50)->unique();
            $table->string('bus_type', 30)->index();
            $table->string('seat_layout_type', 20)->default('2x2');
            $table->unsignedSmallInteger('total_seats');
            $table->json('seat_map');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buses');
    }
};

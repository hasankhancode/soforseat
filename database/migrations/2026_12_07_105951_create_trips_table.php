<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operator_id')->constrained()->cascadeOnDelete();
            $table->foreignId('route_id')->constrained()->restrictOnDelete();
            $table->foreignId('bus_id')->constrained()->restrictOnDelete();
            $table->dateTime('departure_at')->index();
            $table->dateTime('arrival_at');
            $table->unsignedInteger('base_fare');
            $table->string('status', 30)->default('scheduled')->index();
            $table->timestamps();

            $table->index(['route_id', 'departure_at', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('pnr', 20)->unique();
            $table->foreignId('trip_id')->constrained()->restrictOnDelete();
            $table->foreignId('operator_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('booked_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('boarding_stop_id')->nullable()->constrained('trip_stops')->nullOnDelete();
            $table->foreignId('dropping_stop_id')->nullable()->constrained('trip_stops')->nullOnDelete();
            $table->string('passenger_name', 120);
            $table->string('passenger_phone', 20)->index();
            $table->string('passenger_email', 150)->nullable();
            $table->string('passenger_gender', 16)->nullable();
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('service_fee')->default(0);
            $table->unsignedInteger('discount_amount')->default(0);
            $table->unsignedInteger('total_amount');
            $table->string('status', 30)->default('pending')->index();
            $table->string('source', 20)->default('online')->index();
            $table->dateTime('expires_at')->nullable()->index();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['operator_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};

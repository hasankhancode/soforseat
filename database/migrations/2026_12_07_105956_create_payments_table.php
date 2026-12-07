<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('operator_id')->constrained()->restrictOnDelete();
            $table->string('transaction_id', 64)->unique();
            $table->string('gateway', 30)->default('sslcommerz')->index();
            $table->unsignedInteger('amount');
            $table->string('currency', 10)->default('BDT');
            $table->string('status', 30)->default('initiated')->index();
            $table->string('val_id', 80)->nullable();
            $table->string('bank_tran_id', 80)->nullable();
            $table->string('card_type', 60)->nullable();
            $table->json('gateway_payload')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('phone', 20)->nullable()->unique()->after('email');
            $table->string('role', 30)->default('passenger')->index()->after('phone');
            $table->foreignId('operator_id')->nullable()->after('role')->constrained()->nullOnDelete();
            $table->foreignId('counter_id')->nullable()->after('operator_id')->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true)->index()->after('counter_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['operator_id']);
            $table->dropForeign(['counter_id']);
            $table->dropColumn(['phone', 'role', 'operator_id', 'counter_id', 'is_active']);
            $table->string('email')->nullable(false)->change();
        });
    }
};

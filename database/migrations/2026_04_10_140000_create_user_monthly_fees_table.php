<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_monthly_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('year_month')->comment('Πρώτη ημέρα του μήνα (π.χ. 2026-04-01)');
            $table->boolean('is_paid')->default(false);
            $table->decimal('amount', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'year_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_monthly_fees');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('attendance_streak_current')->default(0);
            $table->unsignedInteger('attendance_streak_best')->default(0);
            $table->date('attendance_last_check_in_date')->nullable();
            $table->unsignedInteger('attendance_points')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'attendance_streak_current',
                'attendance_streak_best',
                'attendance_last_check_in_date',
                'attendance_points',
            ]);
        });
    }
};

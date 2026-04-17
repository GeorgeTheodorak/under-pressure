<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedTinyInteger('stat_stamina')->default(1)->after('wallet_coins');
            $table->unsignedTinyInteger('stat_strength')->default(1)->after('stat_stamina');
            $table->unsignedTinyInteger('stat_agility')->default(1)->after('stat_strength');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['stat_stamina', 'stat_strength', 'stat_agility']);
        });
    }
};

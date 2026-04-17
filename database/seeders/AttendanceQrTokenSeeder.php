<?php

namespace Database\Seeders;

use App\Models\AttendanceQrToken;
use Illuminate\Database\Seeder;

class AttendanceQrTokenSeeder extends Seeder
{
    public function run(): void
    {
        if (AttendanceQrToken::query()->exists()) {
            return;
        }

        AttendanceQrToken::query()->create([
            'label' => 'Κύριο γυμναστήριο',
            'token' => AttendanceQrToken::generateTokenString(),
            'is_active' => true,
        ]);
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('settings')->updateOrInsert(
            ['key' => 'attendance_threshold_percent'],
            ['value' => 75.0, 'created_at' => now(), 'updated_at' => now()]
        );
    }
}

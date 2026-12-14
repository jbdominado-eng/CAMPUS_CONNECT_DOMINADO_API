<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $seeders = [
            UserSeeder::class,
            AnnouncementSeeder::class,
            EventSeeder::class,
            ScheduleSeeder::class,
            NotificationSeeder::class,
            ChatbotMessageSeeder::class,
            GradeSeeder::class,
        ];

        if (!app()->isProduction() || filter_var(env('SEED_DEMO_DATA', false), FILTER_VALIDATE_BOOL)) {
            $seeders[] = StudentSeeder::class;
        }

        $this->call($seeders);
    }
}

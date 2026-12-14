<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Notification;
use App\Models\User;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed for Admin
        $admin = User::where('email', 'admin@university.edu')->first();
        if ($admin) {
            Notification::firstOrCreate(
                ['user_id' => $admin->id, 'title' => 'Document Approval'],
                [
                    'message' => 'Your administrative data collection request has been approved by the Dean.',
                    'type' => 'academic',
                    'action_url' => '/announcements',
                ]
            );
        }

        // 2. Seed for Student
        $student = User::where('email', 'student@university.edu')->first() ?? User::where('role', 'student')->first();

        if ($student) {
            Notification::firstOrCreate(
                ['user_id' => $student->id, 'title' => 'Event Reminder'],
                [
                    'message' => 'Don\'t forget! The IT Symposium starts tomorrow at 8 AM.',
                    'type' => 'event',
                    'action_url' => '/events',
                ]
            );

            Notification::firstOrCreate(
                ['user_id' => $student->id, 'title' => 'Grade Update'],
                [
                    'message' => 'Your midterm grade for Mobile Computing has been posted.',
                    'type' => 'academic',
                    'action_url' => '/grades',
                ]
            );
        }
    }
}
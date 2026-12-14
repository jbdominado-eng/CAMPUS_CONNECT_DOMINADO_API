<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Seeder;

class AnnouncementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $author = User::where('email', 'admin@university.edu')->first()
            ?? User::where('role', 'admin')->first();

        if (!$author) {
            return;
        }

        $announcements = [
            [
                'title' => 'Enrollment for 1st Semester Now Open',
                'body' => 'Students may now complete enrollment and subject advising through the CampusConnect portal.',
                'category' => 'Academic',
                'priority' => 'high',
                'is_pinned' => true,
                'expires_at' => null,
            ],
            [
                'title' => 'Campus WiFi Maintenance Notice',
                'body' => 'Campus WiFi access points in Building B and C will undergo scheduled maintenance from 12:00 AM to 4:00 AM.',
                'category' => 'IT Services',
                'priority' => 'medium',
                'is_pinned' => false,
                'expires_at' => now()->addDays(14),
            ],
            [
                'title' => 'University Foundation Week Activities',
                'body' => 'Join student organizations and academic departments for Foundation Week seminars, hackathons, and cultural events.',
                'category' => 'Events',
                'priority' => 'medium',
                'is_pinned' => true,
                'expires_at' => now()->addDays(30),
            ],
        ];

        foreach ($announcements as $item) {
            Announcement::firstOrCreate(
                ['title' => $item['title']],
                array_merge($item, ['user_id' => $author->id])
            );
        }
    }
}


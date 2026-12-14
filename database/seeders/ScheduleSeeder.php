<?php

namespace Database\Seeders;

use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Seeder;

class ScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $targets = User::whereIn('email', [
            'student@university.edu',
            'maria@university.edu',
            'admin@university.edu',
        ])->get();

        if ($targets->isEmpty()) {
            return;
        }

        $entries = [
            [
                'course_code' => 'CS 411',
                'subject_name' => 'Mobile Computing',
                'room' => 'Lab 2',
                'day' => 'Monday',
                'start_time' => '10:00:00',
                'end_time' => '11:30:00',
                'units' => 3,
                'school_year' => '2025-2026',
                'semester' => '1st',
                'instructor' => 'Prof. Maria Santos',
            ],
            [
                'course_code' => 'CS 411',
                'subject_name' => 'Mobile Computing',
                'room' => 'Lab 2',
                'day' => 'Wednesday',
                'start_time' => '10:00:00',
                'end_time' => '11:30:00',
                'units' => 3,
                'school_year' => '2025-2026',
                'semester' => '1st',
                'instructor' => 'Prof. Maria Santos',
            ],
            [
                'course_code' => 'CS 499',
                'subject_name' => 'Capstone Project',
                'room' => 'Consultation Room B',
                'day' => 'Tuesday',
                'start_time' => '13:00:00',
                'end_time' => '15:00:00',
                'units' => 3,
                'school_year' => '2025-2026',
                'semester' => '1st',
                'instructor' => 'Dr. Jose Rizal',
            ],
            [
                'course_code' => 'CS 415',
                'subject_name' => 'Information Assurance and Security',
                'room' => 'Room 304',
                'day' => 'Thursday',
                'start_time' => '08:30:00',
                'end_time' => '10:00:00',
                'units' => 3,
                'school_year' => '2025-2026',
                'semester' => '1st',
                'instructor' => 'Engr. Andres Bonifacio',
            ],
        ];

        foreach ($targets as $user) {
            foreach ($entries as $entry) {
                Schedule::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'course_code' => $entry['course_code'],
                        'day' => $entry['day'],
                        'start_time' => $entry['start_time'],
                        'school_year' => $entry['school_year'],
                        'semester' => $entry['semester'],
                    ],
                    $entry
                );
            }
        }
    }
}

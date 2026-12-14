<?php

namespace Database\Seeders;

use App\Models\Grade;
use App\Models\User;
use Illuminate\Database\Seeder;

class GradeSeeder extends Seeder
{
    public function run(): void
    {
        $students = User::whereIn('email', [
            'student@university.edu',
            'maria@university.edu',
        ])->get();

        if ($students->isEmpty()) {
            return;
        }

        $records = [
            [
                'subject_code' => 'CS 411',
                'subject_name' => 'Mobile Computing',
                'midterm_grade' => 91.50,
                'final_grade' => 93.00,
                'remarks' => 'passed',
                'semester' => '1st',
                'school_year' => '2025-2026',
            ],
            [
                'subject_code' => 'CS 412',
                'subject_name' => 'Software Engineering 2',
                'midterm_grade' => 88.00,
                'final_grade' => 90.25,
                'remarks' => 'passed',
                'semester' => '1st',
                'school_year' => '2025-2026',
            ],
            [
                'subject_code' => 'CS 415',
                'subject_name' => 'Information Assurance and Security',
                'midterm_grade' => 86.50,
                'final_grade' => 89.00,
                'remarks' => 'passed',
                'semester' => '1st',
                'school_year' => '2025-2026',
            ],
            [
                'subject_code' => 'CS 418',
                'subject_name' => 'Web Systems and Technologies',
                'midterm_grade' => 92.00,
                'final_grade' => 94.50,
                'remarks' => 'passed',
                'semester' => '1st',
                'school_year' => '2025-2026',
            ],
            [
                'subject_code' => 'CS 499',
                'subject_name' => 'Capstone Project',
                'midterm_grade' => 90.00,
                'final_grade' => null,
                'remarks' => 'incomplete',
                'semester' => '1st',
                'school_year' => '2025-2026',
            ],
        ];

        foreach ($students as $student) {
            foreach ($records as $record) {
                Grade::firstOrCreate(
                    [
                        'user_id' => $student->id,
                        'subject_code' => $record['subject_code'],
                        'semester' => $record['semester'],
                        'school_year' => $record['school_year'],
                    ],
                    $record
                );
            }
        }
    }
}

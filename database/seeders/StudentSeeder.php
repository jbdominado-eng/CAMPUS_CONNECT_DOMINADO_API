<?php

namespace Database\Seeders;

use App\Models\Student;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        $students = [
            [
                'name' => 'Juan dela Cruz',
                'email' => 'juan@nemsu.edu.ph',
                'course' => 'BSCS',
                'year_level' => 2,
                'student_number' => '2023-00001',
            ],
            [
                'name' => 'Maria Clara Santos',
                'email' => 'maria.clara@nemsu.edu.ph',
                'course' => 'BSIT',
                'year_level' => 3,
                'student_number' => '2022-00045',
            ],
            [
                'name' => 'Crisostomo Ibarra',
                'email' => 'ibarra@nemsu.edu.ph',
                'course' => 'BSCS',
                'year_level' => 4,
                'student_number' => '2021-00012',
            ],
            [
                'name' => 'Basilio Dimasalang',
                'email' => 'basilio@nemsu.edu.ph',
                'course' => 'BSIS',
                'year_level' => 1,
                'student_number' => '2024-00089',
            ],
            [
                'name' => 'Paulita Gomez',
                'email' => 'paulita@nemsu.edu.ph',
                'course' => 'BSCE',
                'year_level' => 2,
                'student_number' => '2023-00102',
            ],
        ];

        foreach ($students as $student) {
            Student::firstOrCreate(
                ['email' => $student['email']],
                $student
            );
        }
    }
}


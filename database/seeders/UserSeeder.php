<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $adminEmail = env('SEED_ADMIN_EMAIL');
            $adminPassword = env('SEED_ADMIN_PASSWORD');

            if (is_string($adminEmail) && $adminEmail !== '' && is_string($adminPassword) && $adminPassword !== '') {
                User::firstOrCreate(
                    ['email' => $adminEmail],
                    [
                        'name' => env('SEED_ADMIN_NAME', 'System Administrator'),
                        'password' => Hash::make($adminPassword),
                        'role' => 'admin',
                    ]
                );
            }

            return;
        }

        $accounts = [
            [
                'email' => 'admin@university.edu',
                'name' => 'Admin User',
                'password' => 'admin@2025',
                'role' => 'admin',
                'student_id' => null,
            ],
            [
                'email' => 'faculty@university.edu',
                'name' => 'Prof. Maria Santos',
                'password' => 'password123',
                'role' => 'faculty',
                'student_id' => null,
            ],
            [
                'email' => 'student@university.edu',
                'name' => 'Juan dela Cruz',
                'password' => 'password123',
                'role' => 'student',
                'student_id' => '2021-00123',
            ],
            [
                'email' => 'maria@university.edu',
                'name' => 'Maria Clara',
                'password' => 'password123',
                'role' => 'student',
                'student_id' => '2021-00456',
            ],
        ];

        foreach ($accounts as $account) {
            User::firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make($account['password']),
                    'role' => $account['role'],
                    'student_id' => $account['student_id'],
                ]
            );
        }
    }
}


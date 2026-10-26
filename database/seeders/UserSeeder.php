<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@university.edu'], // Search condition[cite: 2]
            [
                'name' => 'Admin User',
                'password' => Hash::make('admin@2025'),
                'role' => 'admin' // Assuming role exists[cite: 2]
            ]
        );
    }
}

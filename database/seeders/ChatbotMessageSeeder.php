<?php

namespace Database\Seeders;

use App\Models\ChatbotMessage;
use App\Models\User;
use Illuminate\Database\Seeder;

class ChatbotMessageSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'student@university.edu')->first()
            ?? User::where('email', 'admin@university.edu')->first();

        if (!$user) {
            return;
        }

        $messages = [
            [
                'conversation_id' => 'conv_seed_001',
                'message' => 'When is enrollment for 1st semester?',
                'response' => 'Enrollment for 1st Semester is open. Deadline: August 30. Visit portal.university.edu.',
                'tokens_used' => null,
            ],
            [
                'conversation_id' => 'conv_seed_001',
                'message' => 'How do I connect to campus WiFi?',
                'response' => 'Campus WiFi: UNIV-Student. IT Help Desk: Building C Room 101.',
                'tokens_used' => null,
            ],
        ];

        foreach ($messages as $item) {
            ChatbotMessage::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'conversation_id' => $item['conversation_id'],
                    'message' => $item['message'],
                ],
                $item
            );
        }
    }
}

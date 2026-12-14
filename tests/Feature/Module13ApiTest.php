<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Module13ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_response_uses_flutter_fields_and_computes_summary(): void
    {
        $user = User::factory()->create();
        Schedule::create([
            'user_id' => $user->id,
            'course_code' => 'CS 411',
            'subject_name' => 'Mobile Computing',
            'room' => 'Lab 2',
            'day' => 'Monday',
            'start_time' => '10:00:00',
            'end_time' => '11:30:00',
            'units' => 3,
        ]);

        $response = $this->actingAs($user)->getJson('/api/v1/schedules');

        $response->assertOk()
            ->assertJsonPath('data.summary.total_subjects', 1)
            ->assertJsonPath('data.summary.total_units', 3)
            ->assertJsonPath('data.weekly_schedule.0.day', 'Monday')
            ->assertJsonPath('data.weekly_schedule.0.classes.0.subject_code', 'CS 411')
            ->assertJsonPath('data.weekly_schedule.0.classes.0.subject_name', 'Mobile Computing')
            ->assertJsonPath('data.weekly_schedule.0.classes.0.time_start', '10:00:00')
            ->assertJsonPath('data.weekly_schedule.0.classes.0.time_end', '11:30:00')
            ->assertJsonCount(7, 'data.weekly_schedule');
    }

    public function test_notifications_expose_flutter_fields_filter_by_type_and_count_unread(): void
    {
        $user = User::factory()->create();
        Notification::create([
            'user_id' => $user->id,
            'title' => 'Event Reminder',
            'message' => 'The event starts tomorrow.',
            'type' => 'event',
        ]);
        Notification::create([
            'user_id' => $user->id,
            'title' => 'Grade Update',
            'message' => 'A grade was posted.',
            'type' => 'academic',
            'read_at' => now(),
        ]);

        $response = $this->actingAs($user)->getJson('/api/v1/notifications?type=event');

        $response->assertOk()
            ->assertJsonPath('data.unread_count', 1)
            ->assertJsonPath('data.notifications.0.type', 'event')
            ->assertJsonPath('data.notifications.0.is_read', false)
            ->assertJsonCount(1, 'data.notifications');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRsvp;
use App\Models\Grade;
use App\Models\Schedule;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Module10ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_has_announcements_and_rsvped_events_relationships(): void
    {
        $user = User::factory()->create();
        $this->assertCount(0, $user->announcements);
        $this->assertCount(0, $user->rsvpedEvents);
    }

    public function test_schedule_is_filtered_by_school_year_and_semester(): void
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
            'school_year' => '2025-2026',
            'semester' => '1st',
        ]);
        Schedule::create([
            'user_id' => $user->id,
            'course_code' => 'CS 412',
            'subject_name' => 'Software Engineering',
            'room' => 'Room 1',
            'day' => 'Tuesday',
            'start_time' => '10:00:00',
            'end_time' => '11:30:00',
            'units' => 3,
            'school_year' => '2024-2025',
            'semester' => '2nd',
        ]);

        $this->actingAs($user)->getJson('/api/v1/schedules')
            ->assertOk()
            ->assertJsonPath('data.summary.school_year', '2025-2026')
            ->assertJsonPath('data.summary.semester', '1st')
            ->assertJsonPath('data.summary.total_subjects', 1)
            ->assertJsonPath('data.weekly_schedule.0.classes.0.subject_code', 'CS 411');
    }

    public function test_grade_endpoints_are_scoped_to_authenticated_user(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $grade = Grade::create([
            'user_id' => $owner->id,
            'subject_code' => 'CS 411',
            'subject_name' => 'Mobile Computing',
            'midterm_grade' => 90.5,
            'final_grade' => 93.0,
            'remarks' => 'passed',
            'semester' => '1st',
            'school_year' => '2025-2026',
        ]);

        $this->actingAs($owner)->getJson('/api/v1/grades')
            ->assertOk()
            ->assertJsonPath('data.summary.total_subjects', 1)
            ->assertJsonPath('data.grades.0.subject_code', 'CS 411');
        $this->actingAs($owner)->getJson("/api/v1/grades/{$grade->id}")->assertOk();
        $this->actingAs($other)->getJson("/api/v1/grades/{$grade->id}")->assertNotFound();
    }

    public function test_student_cannot_create_grade_for_another_user(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $other = User::factory()->create();

        $this->actingAs($student)->postJson('/api/v1/grades', [
            'user_id' => $other->id,
            'subject_code' => 'CS 411',
            'subject_name' => 'Mobile Computing',
            'semester' => '1st',
            'school_year' => '2025-2026',
        ])->assertForbidden();

        $faculty = User::factory()->create(['role' => 'faculty']);
        $created = $this->actingAs($faculty)->postJson('/api/v1/grades', [
            'user_id' => $student->id,
            'subject_code' => 'CS 411',
            'subject_name' => 'Mobile Computing',
            'midterm_grade' => 89.5,
            'final_grade' => 92.0,
            'remarks' => 'passed',
            'semester' => '1st',
            'school_year' => '2025-2026',
        ])->assertStatus(201);

        $gradeId = $created->json('data.id');
        $this->actingAs($faculty)->putJson("/api/v1/grades/{$gradeId}", [
            'final_grade' => 94.0,
        ])->assertOk()->assertJsonPath('data.final_grade', 94);

        $this->actingAs($faculty)->deleteJson("/api/v1/grades/{$gradeId}")->assertOk();
    }

    public function test_faculty_can_manage_schedules_and_student_is_forbidden(): void
    {
        $faculty = User::factory()->create(['role' => 'faculty']);
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)->postJson('/api/v1/schedules', [
            'user_id' => $student->id,
            'course_code' => 'CS 411',
            'subject_name' => 'Mobile Computing',
            'room' => 'Lab 2',
            'day' => 'Monday',
            'start_time' => '10:00:00',
            'end_time' => '11:30:00',
        ])->assertForbidden();

        $created = $this->actingAs($faculty)->postJson('/api/v1/schedules', [
            'user_id' => $student->id,
            'course_code' => 'CS 411',
            'subject_name' => 'Mobile Computing',
            'room' => 'Lab 2',
            'day' => 'Monday',
            'start_time' => '10:00:00',
            'end_time' => '11:30:00',
            'units' => 3,
            'instructor' => 'Prof. Santos',
        ])->assertStatus(201);

        $scheduleId = $created->json('data.id');
        $this->actingAs($faculty)->putJson("/api/v1/schedules/{$scheduleId}", [
            'end_time' => '09:00:00',
        ])->assertStatus(422)->assertJsonValidationErrors(['end_time']);

        $this->actingAs($faculty)->putJson("/api/v1/schedules/{$scheduleId}", [
            'room' => 'Lab 5',
        ])->assertOk()->assertJsonPath('data.room', 'Lab 5');

        $this->actingAs($faculty)->deleteJson("/api/v1/schedules/{$scheduleId}")->assertOk();
    }

    public function test_rsvp_enforces_capacity_deadline_and_event_status(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $fullEvent = $this->createEvent(['capacity' => 1]);
        EventRsvp::create([
            'user_id' => User::factory()->create()->id,
            'event_id' => $fullEvent->id,
            'status' => 'confirmed',
            'rsvp_at' => now(),
        ]);
        $this->actingAs($user)->postJson("/api/v1/events/{$fullEvent->id}/rsvp")->assertStatus(409);

        $expiredEvent = $this->createEvent(['registration_deadline' => now()->subDay()->toDateString()]);
        $this->actingAs($user)->postJson("/api/v1/events/{$expiredEvent->id}/rsvp")->assertStatus(422);

        $cancelledEvent = $this->createEvent(['status' => 'cancelled']);
        $this->actingAs($user)->postJson("/api/v1/events/{$cancelledEvent->id}/rsvp")->assertStatus(422);
    }

    public function test_database_seeder_is_idempotent_and_persists_module_10_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $firstCounts = [
            'users' => User::count(),
            'announcements' => \App\Models\Announcement::count(),
            'grades' => Grade::count(),
            'chatbot_messages' => \App\Models\ChatbotMessage::count(),
        ];

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($firstCounts['users'], User::count());
        $this->assertSame($firstCounts['announcements'], \App\Models\Announcement::count());
        $this->assertSame($firstCounts['grades'], Grade::count());
        $this->assertSame($firstCounts['chatbot_messages'], \App\Models\ChatbotMessage::count());
        $this->assertGreaterThanOrEqual(5, Grade::where('user_id', User::where('email', 'student@university.edu')->value('id'))->count());
    }

    private function createEvent(array $overrides = []): Event
    {
        $organizer = User::factory()->create(['role' => 'admin']);

        return Event::create(array_merge([
            'user_id' => $organizer->id,
            'title' => 'Campus Test Event '.uniqid(),
            'description' => 'Test event.',
            'location' => 'Main Hall',
            'date' => now()->addDays(10)->toDateString(),
            'time_start' => '09:00:00',
            'time_end' => '10:30:00',
            'category' => 'Academic',
            'capacity' => 10,
            'status' => 'upcoming',
            'is_free' => true,
            'registration_deadline' => now()->addDays(5)->toDateString(),
        ], $overrides));
    }
}

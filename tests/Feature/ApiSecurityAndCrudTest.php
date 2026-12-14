<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Event;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiSecurityAndCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_and_profile_update_reject_duplicate_student_id_with_422(): void
    {
        User::factory()->create(['student_id' => '2025-0001']);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Second Student',
            'email' => 'second@university.edu',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'student_id' => '2025-0001',
        ])->assertStatus(422)->assertJsonValidationErrors(['student_id']);

        $other = User::factory()->create(['student_id' => '2025-0002']);
        $this->actingAs($other)->putJson('/api/v1/auth/me', [
            'student_id' => '2025-0001',
        ])->assertStatus(422)->assertJsonValidationErrors(['student_id']);
    }

    public function test_login_preserves_existing_tokens_and_store_user_is_admin_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'password' => 'secret123']);
        $student = User::factory()->create(['role' => 'student']);

        $firstLogin = $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'secret123',
        ])->assertOk();
        $secondLogin = $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'secret123',
        ])->assertOk();

        $this->assertNotSame($firstLogin->json('data.token'), $secondLogin->json('data.token'));
        $this->assertSame(2, $admin->tokens()->count());

        $this->actingAs($student)->postJson('/api/v1/users', [
            'name' => 'Blocked',
            'email' => 'blocked@university.edu',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'faculty',
        ])->assertForbidden();

        $this->actingAs($admin)->postJson('/api/v1/users', [
            'name' => 'New Faculty',
            'email' => 'newfaculty@university.edu',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'faculty',
            'student_id' => null,
        ])->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.role', 'faculty')
            ->assertJsonMissingPath('data.user.password');
    }

    public function test_announcements_and_events_filters_and_role_guards_work(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $faculty = User::factory()->create(['role' => 'faculty']);
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($faculty)->postJson('/api/v1/announcements', [
            'title' => 'Faculty Blocked',
            'body' => 'Only admin can post announcements.',
            'category' => 'Academic',
        ])->assertForbidden();

        $this->actingAs($admin)->postJson('/api/v1/announcements', [
            'title' => 'Admin Notice',
            'body' => 'Important update.',
            'category' => 'Academic',
            'is_pinned' => true,
        ])->assertStatus(201);

        $this->actingAs($student)->getJson('/api/v1/announcements?category=Academic&pinned=true')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $eventRes = $this->actingAs($faculty)->postJson('/api/v1/events', [
            'title' => 'Tech Talk',
            'description' => 'API security talk.',
            'location' => 'Auditorium',
            'date' => now()->addDays(5)->toDateString(),
            'time_start' => '09:00:00',
            'time_end' => '11:00:00',
            'category' => 'Technology',
            'capacity' => 50,
            'is_free' => true,
        ])->assertStatus(201);

        $eventId = $eventRes->json('data.id');

        $this->actingAs($faculty)->putJson("/api/v1/events/{$eventId}", [
            'time_end' => '08:00:00',
        ])->assertStatus(422)->assertJsonValidationErrors(['time_end']);

        $this->actingAs($student)->getJson('/api/v1/events?category=Technology&free=true')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.rsvp_count', 0)
            ->assertJsonPath('data.0.seats_available', 50);
    }

    public function test_notifications_mark_all_read_and_chatbot_persist_with_idor_protection(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $n1 = Notification::create([
            'user_id' => $user->id,
            'title' => 'N1',
            'message' => 'First',
            'type' => 'info',
        ]);
        Notification::create([
            'user_id' => $other->id,
            'title' => 'Other',
            'message' => 'Private',
            'type' => 'info',
        ]);

        $this->actingAs($other)->patchJson("/api/v1/notifications/{$n1->id}/read")->assertNotFound();

        $this->actingAs($user)->patchJson('/api/v1/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.marked_count', 1);

        $this->actingAs($user)->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 0);

        $this->actingAs($user)->postJson('/api/v1/chatbot', [
            'message' => 'When is enrollment?',
        ])->assertOk()
            ->assertJsonPath('data.powered_by', 'Rule-based');

        $this->actingAs($user)->getJson('/api/v1/chatbot/history')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}

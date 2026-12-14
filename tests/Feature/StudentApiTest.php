<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['role' => 'faculty']);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->getJson('/api/students');
        $response->assertUnauthorized();
    }

    public function test_get_paginated_students_with_top_level_meta_keys(): void
    {
        Student::create([
            'name' => 'Juan dela Cruz',
            'email' => 'juan@nemsu.edu.ph',
            'course' => 'BSCS',
            'year_level' => 2,
            'student_number' => '2023-00001',
        ]);

        $response = $this->actingAs($this->user)->getJson('/api/students');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'email',
                        'course',
                        'year_level',
                        'student_number',
                        'created_at',
                        'updated_at',
                    ],
                ],
                'links',
                'meta',
                'total',
                'last_page',
            ])
            ->assertJsonPath('total', 1)
            ->assertJsonPath('last_page', 1)
            ->assertJsonPath('data.0.name', 'Juan dela Cruz');
    }

    public function test_search_students_filters_by_query(): void
    {
        Student::create([
            'name' => 'Juan dela Cruz',
            'email' => 'juan@nemsu.edu.ph',
            'course' => 'BSCS',
            'year_level' => 2,
            'student_number' => '2023-00001',
        ]);

        Student::create([
            'name' => 'Maria Clara',
            'email' => 'maria@nemsu.edu.ph',
            'course' => 'BSIT',
            'year_level' => 3,
            'student_number' => '2023-00002',
        ]);

        $response = $this->actingAs($this->user)->getJson('/api/students?search=Juan');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Juan dela Cruz');
    }

    public function test_create_student_succeeds_with_valid_data(): void
    {
        $payload = [
            'name' => 'Pedro Penduko',
            'email' => 'pedro@nemsu.edu.ph',
            'course' => 'BSIS',
            'year_level' => 1,
            'student_number' => '2024-00123',
        ];

        $response = $this->actingAs($this->user)->postJson('/api/students', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Pedro Penduko')
            ->assertJsonPath('data.email', 'pedro@nemsu.edu.ph');

        $this->assertDatabaseHas('students', [
            'email' => 'pedro@nemsu.edu.ph',
        ]);
    }

    public function test_create_student_fails_with_invalid_data(): void
    {
        $response = $this->actingAs($this->user)->postJson('/api/students', [
            'name' => '',
            'email' => 'invalid-email',
            'course' => '',
            'year_level' => 99, // Max is 5
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'course', 'year_level']);
    }

    public function test_show_student_returns_single_student_object(): void
    {
        $student = Student::create([
            'name' => 'Simoun Ibarra',
            'email' => 'simoun@nemsu.edu.ph',
            'course' => 'BSCS',
            'year_level' => 4,
            'student_number' => '2020-00999',
        ]);

        $response = $this->actingAs($this->user)->getJson("/api/students/{$student->id}");

        $response->assertOk()
            ->assertJsonPath('id', $student->id)
            ->assertJsonPath('name', 'Simoun Ibarra');
    }

    public function test_update_student_ignores_own_unique_fields(): void
    {
        $student = Student::create([
            'name' => 'Original Name',
            'email' => 'orig@nemsu.edu.ph',
            'course' => 'BSCS',
            'year_level' => 2,
            'student_number' => '2023-99999',
        ]);

        $response = $this->actingAs($this->user)->putJson("/api/students/{$student->id}", [
            'name' => 'Updated Name',
            'email' => 'orig@nemsu.edu.ph', // Keep same email
            'course' => 'BSCS',
            'year_level' => 3,
            'student_number' => '2023-99999', // Keep same student number
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.year_level', 3);

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'name' => 'Updated Name',
            'year_level' => 3,
        ]);
    }

    public function test_student_role_cannot_list_or_modify_student_records(): void
    {
        $studentUser = User::factory()->create(['role' => 'student']);

        $this->actingAs($studentUser)->getJson('/api/students')->assertForbidden();
        $this->actingAs($studentUser)->postJson('/api/students', [
            'name' => 'Blocked Create',
            'email' => 'blocked@nemsu.edu.ph',
            'course' => 'BSCS',
            'year_level' => 1,
        ])->assertForbidden();
    }

    public function test_student_can_view_only_matching_own_record(): void
    {
        $studentUser = User::factory()->create([
            'role' => 'student',
            'email' => 'own@nemsu.edu.ph',
            'student_id' => 'OWN-100',
        ]);
        $ownRecord = Student::create([
            'name' => 'Own Student',
            'email' => 'own@nemsu.edu.ph',
            'course' => 'BSCS',
            'year_level' => 2,
            'student_number' => 'OWN-100',
        ]);
        $otherRecord = Student::create([
            'name' => 'Other Student',
            'email' => 'other@nemsu.edu.ph',
            'course' => 'BSIT',
            'year_level' => 3,
            'student_number' => 'OTHER-200',
        ]);

        $this->actingAs($studentUser)->getJson("/api/students/{$ownRecord->id}")
            ->assertOk()
            ->assertJsonPath('name', 'Own Student');
        $this->actingAs($studentUser)->getJson("/api/students/{$otherRecord->id}")->assertForbidden();
    }

    public function test_per_page_is_clamped_to_at_least_one(): void
    {
        $this->actingAs($this->user)->getJson('/api/students?per_page=0')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 1);
    }

    public function test_delete_student_removes_record(): void
    {
        $student = Student::create([
            'name' => 'To Be Deleted',
            'email' => 'delete.me@nemsu.edu.ph',
            'course' => 'BSIT',
            'year_level' => 1,
            'student_number' => '2024-99999',
        ]);

        $response = $this->actingAs($this->user)->deleteJson("/api/students/{$student->id}");

        $response->assertNoContent();

        $this->assertDatabaseMissing('students', [
            'id' => $student->id,
        ]);
    }
}


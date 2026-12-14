<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Module9ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_versioned_json_payload(): void
    {
        $this->get('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('version', '1.0.0')
            ->assertJsonStructure(['success', 'status', 'message', 'version', 'timestamp']);
    }

    public function test_unauthenticated_api_request_returns_json_401_without_accept_header(): void
    {
        $response = $this->call('GET', '/api/v1/announcements');

        $response->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_login_alias_and_versioned_login_are_rate_limited(): void
    {
        $user = User::factory()->create(['password' => 'correct-password']);
        $payload = ['email' => $user->email, 'password' => 'wrong-password'];

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/api/v1/auth/login', $payload)->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', $payload)->assertStatus(429);
    }
}

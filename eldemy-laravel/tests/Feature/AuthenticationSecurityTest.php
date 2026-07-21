<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthenticationSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_web_registration_is_closed(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Unauthorized Instructor',
            'email' => 'unauthorized@example.com',
            'password' => 'password123',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'unauthorized@example.com']);
    }

    public function test_api_passwords_require_at_least_eight_characters(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Peserta Test',
            'email' => 'peserta@example.com',
            'password' => 'short7',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_logout_revokes_the_current_access_token(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PESERTA]);
        $token = $user->createToken('test-device')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_new_mobile_tokens_have_an_expiration_time(): void
    {
        User::factory()->create([
            'role' => User::ROLE_PESERTA,
            'email' => 'login@example.com',
        ]);

        $this->postJson('/api/login-email', [
            'email' => 'login@example.com',
            'password' => 'password',
        ])->assertOk()->assertJsonStructure(['token']);

        $this->assertNotNull(
            User::where('email', 'login@example.com')->firstOrFail()->tokens()->firstOrFail()->expires_at
        );
    }

    public function test_participant_cannot_open_instructor_management_api(): void
    {
        $participant = User::factory()->create(['role' => User::ROLE_PESERTA]);
        Sanctum::actingAs($participant);

        $this->getJson('/api/instructor/courses')->assertForbidden();
    }

    public function test_admin_can_open_instructor_management_api(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Sanctum::actingAs($admin);

        $this->getJson('/api/instructor/courses')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_google_login_rejects_token_for_another_client(): void
    {
        config()->set('services.google.android_client_id', 'eldemy-client-id');
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'foreign-client-id',
                'email' => 'peserta@example.com',
                'email_verified' => 'true',
                'sub' => 'google-user-id',
            ]),
        ]);

        $this->postJson('/api/auth/google', ['id_token' => 'fake-token'])
            ->assertUnauthorized()
            ->assertJsonPath('success', false);

        $this->assertDatabaseMissing('users', ['email' => 'peserta@example.com']);
    }
}

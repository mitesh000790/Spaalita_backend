<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RecaptchaTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_login_verifies_recaptcha_with_the_expected_action(): void
    {
        $user = User::factory()->create([
            'email' => 'jane@example.com',
            'password' => bcrypt('Secret@1'),
        ]);
        config(['services.recaptcha.enabled' => true, 'services.recaptcha.secret' => 'test-secret']);
        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => true,
                'score' => 0.9,
                'action' => 'user_login',
            ]),
        ]);

        $this->postJson('/api/users/login', [
            'email' => 'jane@example.com',
            'password' => 'Secret@1',
            'g-recaptcha-response' => 'valid-token',
        ])
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id);

        Http::assertSent(fn ($request) => $request['secret'] === 'test-secret'
            && $request['response'] === 'valid-token');
    }

    public function test_forgot_password_requires_a_recaptcha_token(): void
    {
        config(['services.recaptcha.enabled' => true]);

        $this->postJson('/api/users/forgot-password', ['email' => 'jane@example.com'])
            ->assertStatus(400)
            ->assertJsonPath('message', 'Email or userName is required');
    }

    public function test_recaptcha_rejects_a_wrong_action(): void
    {
        config(['services.recaptcha.enabled' => true, 'services.recaptcha.secret' => 'test-secret']);
        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => true,
                'score' => 0.9,
                'action' => 'other_action',
            ]),
        ]);

        $this->postJson('/api/users/login', [
            'email' => 'jane@example.com',
            'password' => 'Secret@1',
            'g-recaptcha-response' => 'wrong-action-token',
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'reCAPTCHA verification failed. Please try again.');
    }

    public function test_recaptcha_fails_closed_when_the_secret_is_missing(): void
    {
        config([
            'services.recaptcha.enabled' => true,
            'services.recaptcha.secret' => null,
        ]);

        $this->postJson('/api/users/login', [
            'email' => 'jane@example.com',
            'password' => 'Secret@1',
            'g-recaptcha-response' => 'test-token',
        ])
            ->assertStatus(503)
            ->assertJsonPath('success', false);
    }
}

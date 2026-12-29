<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Refused input for sign-in, account, contact, newsletter, shipping and tax endpoints.
 */
class ValidationRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_endpoints_succeed(): void
    {
        $this->postJson('/api/admin/logout')->assertOk()->assertJsonPath('message', 'Logout successful');
        $this->postJson('/api/users/logout')->assertOk()->assertJsonPath('message', 'Logout successful');
    }

    public function test_an_inactive_admin_cannot_log_in(): void
    {
        $admin = Admin::factory()->inactive()->create();

        $this->postJson('/api/admin/login', ['username' => $admin->username, 'password' => 'password'])->assertStatus(403);
    }

    public function test_an_expired_reset_link_is_refused(): void
    {
        $user = User::factory()->create([
            'reset_password_token' => hash('sha256', 'abc'),
            'reset_password_expire' => now()->subMinute(),
        ]);
        $password = $user->password;

        $this->postJson('/api/users/reset-password/abc', ['password' => 'new-password'])->assertStatus(400);
        $this->assertSame($password, $user->fresh()->password);
    }

    public function test_user_account_rejections(): void
    {
        $admin = $this->asAdmin();
        $user = User::factory()->create();
        $missing = '0123456789abcdef01234567';

        $this->postJson('/api/users', [
            'userName' => 'new', 'firstName' => 'A', 'lastName' => 'B', 'email' => $user->email, 'phone' => '1',
            'country' => 'CA', 'city' => 'C', 'address' => 'D', 'postalCode' => 'E', 'password' => 'secret',
        ], $admin)->assertStatus(409);
        $this->getJson("/api/users/{$missing}", $admin)->assertNotFound();
        $this->putJson("/api/users/{$missing}", ['city' => 'x'], $admin)->assertNotFound();
        $this->deleteJson("/api/users/{$missing}", [], $admin)->assertNotFound();
        $this->putJson("/api/users/{$user->id}", ['newsletterOption' => 'daily'], $admin)
            ->assertStatus(400)->assertJsonPath('message', 'Invalid newsletter option');
        $this->putJson("/api/users/{$user->id}/addresses", [], $admin)
            ->assertStatus(400)->assertJsonPath('message', 'No address data provided');
    }

    public function test_contact_requires_every_field(): void
    {
        $complete = ['name' => 'A', 'email' => 'a@example.com', 'phone' => '1', 'subject' => 'S', 'message' => 'M'];

        foreach (array_keys($complete) as $field) {
            $this->postJson('/api/contact', array_diff_key($complete, [$field => true]))->assertStatus(400);
        }

        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_newsletter_refuses_invalid_addresses(): void
    {
        foreach (['', 'not-an-email', ['a@example.com']] as $email) {
            $this->postJson('/api/newsletter/subscribe', ['email' => $email])->assertStatus(400);
            $this->postJson('/api/newsletter/unsubscribe', ['email' => $email])->assertStatus(400);
        }

        $this->assertDatabaseCount('newsletter_subscribers', 0);
    }

    public function test_shipping_rate_limits_and_tax_quote_input(): void
    {
        $admin = $this->asAdmin();

        foreach (['abc', -1, 10001] as $rate) {
            $this->putJson('/api/shipping', ['flatRate' => $rate], $admin)->assertStatus(400);
        }

        $this->postJson('/api/tax/quote', [])->assertStatus(400)->assertJsonPath('message', 'Items are required');
        $this->postJson('/api/tax/quote', ['items' => [['productId' => 'nope', 'qty' => 1]]])
            ->assertStatus(400)->assertJsonPath('code', 'ITEM_UNAVAILABLE');
    }
}

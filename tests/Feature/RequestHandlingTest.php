<?php

namespace Tests\Feature;

use App\Mail\PasswordReset;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

/**
 * Body parsing, response format, optional sign-in and email delivery failures.
 */
class RequestHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_url_encoded_bodies_are_read(): void
    {
        $this->call('POST', '/api/contact', [], [], [], ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'],
            'name=Jo+Ann&email=jo%40example.com&phone=1&subject=Hi&message=a%26b')->assertCreated();

        $contact = Contact::query()->sole();
        $this->assertSame(['Jo Ann', 'jo@example.com', 'a&b'], [$contact->name, $contact->email, $contact->message]);
    }

    public function test_slashes_and_unicode_are_not_escaped(): void
    {
        $body = $this->postJson('/api/contact', ['name' => 'Zoë', 'email' => 'z@example.com', 'phone' => '1', 'subject' => 'a/b', 'message' => 'm'])
            ->assertCreated()->getContent();

        $this->assertStringContainsString('"Zoë"', $body);
        $this->assertStringContainsString('"a/b"', $body);
    }

    public function test_a_wrong_method_answers_json(): void
    {
        $this->patchJson('/api/products')->assertNotFound()->assertJsonPath('message', 'Cannot PATCH /api/products');
    }

    public function test_a_bad_token_at_checkout_counts_as_a_guest(): void
    {
        $this->postJson('/api/orders', ['items' => [['name' => 'x']], 'totalAmount' => 1], ['Authorization' => 'Bearer nonsense'])
            ->assertStatus(400)->assertJsonPath('message', 'Guest information required');
    }

    public function test_a_failed_reset_email_reports_an_error_without_the_link(): void
    {
        User::factory()->create(['email' => 'jane@example.com']);
        Mail::shouldReceive('to')->andThrow(new RuntimeException('mail server down'));

        $body = $this->postJson('/api/users/forgot-password', ['email' => 'jane@example.com'])
            ->assertStatus(500)->assertJsonPath('success', false)->getContent();

        $this->assertStringNotContainsString('reset-password/', $body);
    }

    public function test_the_reset_email_is_addressed_and_worded(): void
    {
        $mail = new PasswordReset('Jane', 'https://example.com/reset-password/abc', 15);

        $mail->assertHasSubject('Reset your password');
        $mail->assertSeeInHtml('Jane');
        $mail->assertSeeInHtml('https://example.com/reset-password/abc');
        $mail->assertSeeInHtml('15 minutes');
    }
}

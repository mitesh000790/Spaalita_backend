<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_orders_are_not_found(): void
    {
        $admin = $this->asAdmin();
        $missing = '0123456789abcdef01234567';

        $this->putJson("/api/orders/{$missing}/status", ['status' => 'paid'], $admin)->assertNotFound();
        $this->putJson("/api/orders/{$missing}", ['status' => 'paid'], $admin)->assertNotFound();
        $this->deleteJson("/api/orders/{$missing}", [], $admin)->assertNotFound();
    }

    public function test_webhook_refuses_a_missing_or_wrong_signature(): void
    {
        $this->postJson('/api/orders/webhook', ['type' => 'payment_intent.succeeded'])->assertStatus(400);
        $this->postJson('/api/orders/webhook', ['type' => 'payment_intent.succeeded'], ['Stripe-Signature' => 't=1,v1=bad'])
            ->assertStatus(400);
    }

    public function test_webhook_acknowledges_events_it_does_not_act_on(): void
    {
        Mail::fake();

        foreach (['payment_intent.created', 'payment_intent.succeeded', 'payment_intent.payment_failed'] as $type) {
            $payload = json_encode(['id' => 'evt_1', 'object' => 'event', 'type' => $type, 'data' => ['object' => ['id' => 'pi_unknown', 'object' => 'payment_intent']]]);
            $time = time();
            $signature = "t={$time},v1=".hash_hmac('sha256', "{$time}.{$payload}", 'whsec_testing');

            $this->call('POST', '/api/orders/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'], $payload)
                ->assertOk()->assertExactJson(['received' => true]);
        }

        Mail::assertNothingSent();
    }
}

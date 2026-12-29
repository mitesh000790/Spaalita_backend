<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingPolicyTest extends TestCase
{
    use RefreshDatabase;

    private const MISSING = '0123456789abcdef01234567';

    public function test_create_list_show_update_and_delete(): void
    {
        $admin = $this->asAdmin();

        $id = $this->postJson('/api/booking-policies', ['title' => ' Cancellations ', 'description' => '24 hours'], $admin)
            ->assertCreated()
            ->assertJsonPath('data.title', 'Cancellations')
            ->assertJsonPath('data.status', 'inactive')
            ->json('data._id');

        $this->getJson('/api/booking-policies')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/booking-policies/{$id}")->assertOk()->assertJsonPath('data.description', '24 hours');
        $this->putJson("/api/booking-policies/{$id}", ['description' => '48 hours'], $admin)
            ->assertOk()->assertJsonPath('data.title', 'Cancellations')->assertJsonPath('data.description', '48 hours');

        $this->deleteJson("/api/booking-policies/{$id}", [], $admin)->assertOk();
        $this->getJson("/api/booking-policies/{$id}")->assertNotFound();
    }

    public function test_validation_and_missing_records(): void
    {
        $admin = $this->asAdmin();

        $this->postJson('/api/booking-policies', ['title' => 'No description'], $admin)
            ->assertStatus(400)->assertJsonPath('message', 'All fields are required');
        $this->putJson('/api/booking-policies/'.self::MISSING, ['title' => 'x'], $admin)->assertNotFound();
        $this->deleteJson('/api/booking-policies/'.self::MISSING, [], $admin)->assertNotFound();
    }

    public function test_activating_a_missing_policy_leaves_the_active_one_alone(): void
    {
        $admin = $this->asAdmin();
        $id = $this->postJson('/api/booking-policies', ['title' => 'A', 'description' => 'B', 'status' => 'active'], $admin)
            ->json('data._id');

        $this->putJson('/api/booking-policies/'.self::MISSING, ['status' => 'active'], $admin)->assertNotFound();

        $this->getJson("/api/booking-policies/{$id}")->assertJsonPath('data.status', 'active');
    }

    public function test_saving_the_active_policy_again_keeps_it_active(): void
    {
        $admin = $this->asAdmin();
        $id = $this->postJson('/api/booking-policies', ['title' => 'A', 'description' => 'B', 'status' => 'active'], $admin)
            ->json('data._id');

        $this->putJson("/api/booking-policies/{$id}", ['status' => 'active'], $admin)->assertOk();

        $this->getJson("/api/booking-policies/{$id}")->assertJsonPath('data.status', 'active');
    }
}

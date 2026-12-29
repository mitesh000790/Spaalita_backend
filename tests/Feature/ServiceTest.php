<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceTest extends TestCase
{
    use RefreshDatabase;

    private const MISSING = '0123456789abcdef01234567';

    public function test_show_update_and_search(): void
    {
        $admin = $this->asAdmin();
        $id = $this->postJson('/api/services', ['serviceName' => 'Massage', 'serviceDescription' => 'Relax'], $admin)
            ->assertCreated()->json('data._id');

        $this->getJson("/api/services/{$id}")->assertOk()->assertJsonPath('data.serviceName', 'Massage');
        $this->putJson("/api/services/{$id}", ['serviceName' => 'Hot stone'], $admin)
            ->assertOk()
            ->assertJsonPath('data.serviceName', 'Hot stone')
            ->assertJsonPath('data.serviceDescription', 'Relax');

        $this->getJson('/api/services?search=stone')->assertOk()->assertJsonPath('pagination.total', 1);
        $this->getJson('/api/services?search=%25')->assertOk()->assertJsonPath('pagination.total', 0);
    }

    public function test_validation_and_missing_records(): void
    {
        $admin = $this->asAdmin();

        $this->postJson('/api/services', ['serviceName' => 'x'], $admin)
            ->assertStatus(400)->assertJsonPath('message', 'All fields are required');
        $this->getJson('/api/services/'.self::MISSING)->assertNotFound();
        $this->putJson('/api/services/'.self::MISSING, ['serviceName' => 'x'], $admin)->assertNotFound();
        $this->deleteJson('/api/services/'.self::MISSING, [], $admin)->assertNotFound();
        $this->getJson('/api/services?page=abc')->assertStatus(500)->assertJsonPath('success', false);
    }
}

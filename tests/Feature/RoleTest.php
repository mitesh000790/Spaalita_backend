<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase;

    private const MISSING = '0123456789abcdef01234567';

    public function test_show_update_and_delete(): void
    {
        $admin = $this->asAdmin();
        $id = $this->postJson('/api/roles', ['name' => 'Editor'], $admin)->assertCreated()->json('data._id');

        $this->getJson("/api/roles/{$id}", $admin)->assertOk()->assertJsonPath('data.name', 'Editor');
        $this->putJson("/api/roles/{$id}", ['name' => 'Editor', 'description' => ' Writes '], $admin)
            ->assertOk()->assertJsonPath('data.description', 'Writes');

        $this->deleteJson("/api/roles/{$id}", [], $admin)->assertOk();
        $this->getJson("/api/roles/{$id}", $admin)->assertNotFound();
    }

    public function test_rejections(): void
    {
        $admin = $this->asAdmin();
        $this->postJson('/api/roles', [], $admin)->assertStatus(400)->assertJsonPath('message', 'Role name is required');

        $this->postJson('/api/roles', ['name' => 'Editor'], $admin)->assertCreated();
        $id = $this->postJson('/api/roles', ['name' => 'Viewer'], $admin)->assertCreated()->json('data._id');

        $this->putJson("/api/roles/{$id}", ['name' => 'Editor'], $admin)->assertStatus(409);
        $this->putJson('/api/roles/'.self::MISSING, ['name' => 'Other'], $admin)->assertNotFound();
        $this->deleteJson('/api/roles/'.self::MISSING, [], $admin)->assertNotFound();
    }
}

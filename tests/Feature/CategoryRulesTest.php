<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_sibling_names_are_unique_ignoring_case(): void
    {
        $admin = $this->asAdmin();
        $root = Category::factory()->create(['name' => 'Skin']);
        $other = Category::factory()->create(['name' => 'Hair']);
        Category::factory()->childOf($root)->create(['name' => 'Toner']);

        $this->postJson('/api/category', ['name' => ' skin ', 'slug' => 's'], $admin)->assertStatus(409);
        $this->postJson('/api/category', ['name' => 'TONER', 'slug' => 't', 'parentId' => $root->id], $admin)->assertStatus(409);
        $this->putJson("/api/category/{$other->id}", ['name' => 'Skin'], $admin)->assertStatus(409);
        // The same name is fine under another parent
        $this->postJson('/api/category', ['name' => 'Toner', 'slug' => 't2', 'parentId' => $other->id], $admin)->assertCreated();
    }

    public function test_unknown_ids_are_not_found(): void
    {
        $admin = $this->asAdmin();
        $missing = '0123456789abcdef01234567';

        $this->getJson("/api/category/{$missing}")->assertNotFound();
        $this->putJson("/api/category/{$missing}", ['name' => 'x'], $admin)->assertNotFound();
        $this->deleteJson("/api/category/{$missing}", [], $admin)->assertNotFound();
        $this->postJson('/api/category', ['name' => 'x', 'slug' => 'x', 'parentId' => $missing], $admin)->assertNotFound();
    }
}

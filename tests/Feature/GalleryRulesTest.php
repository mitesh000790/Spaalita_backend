<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_invalid_requests_are_refused(): void
    {
        Storage::fake('uploads');
        $admin = $this->asAdmin();
        $missing = '0123456789abcdef01234567';

        $this->getJson('/api/gallery?date=31-02-2026')->assertStatus(500)->assertJsonPath('message', 'Server error fetching gallery');
        $this->putJson("/api/gallery/{$missing}", [], $admin)->assertStatus(400)->assertJsonPath('message', 'No image provided for update.');
        $this->multipart('PUT', "/api/gallery/{$missing}", [], [['image', 'a.png', 'image/png']], $admin)->assertNotFound();
        $this->multipart('POST', '/api/gallery/create', [], [['images', 'a.php', 'text/x-php']], $admin)
            ->assertStatus(500)->assertJsonPath('error', 'Invalid file type. Only jpg, png, gif allowed.');
        $this->multipart('POST', '/api/gallery/create', [], array_fill(0, 11, ['images', 'a.png', 'image/png']), $admin)
            ->assertStatus(500)->assertJsonPath('error', 'Unexpected field');

        $this->assertDatabaseCount('galleries', 0);
    }
}

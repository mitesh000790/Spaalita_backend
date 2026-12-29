<?php

namespace Tests\Feature;

use App\Exceptions\UploadException;
use App\Services\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageUploadServiceTest extends TestCase
{
    public function test_a_script_name_never_keeps_its_extension(): void
    {
        Storage::fake('uploads');
        $file = UploadedFile::fake()->createWithContent('shell.php', self::pngBytes())->mimeType('image/png');

        $name = (new ImageUploadService)->store($file, 'products');

        $this->assertStringEndsNotWith('.php', $name);
        Storage::disk('uploads')->assertExists("products/{$name}");
    }

    public function test_data_uris_and_deletion(): void
    {
        Storage::fake('uploads');
        $service = new ImageUploadService;
        $name = $service->storeDataUri('data:image/png;base64,'.base64_encode(self::pngBytes()), 'gallery');

        $service->delete('https://example.com/'.$name, 'gallery');
        Storage::disk('uploads')->assertExists("gallery/{$name}");
        $service->delete("/uploads/gallery/{$name}", 'gallery');
        Storage::disk('uploads')->assertMissing("gallery/{$name}");

        $this->expectException(UploadException::class);
        $service->storeDataUri('data:image/png;base64,'.base64_encode('not an image'), 'gallery');
    }
}

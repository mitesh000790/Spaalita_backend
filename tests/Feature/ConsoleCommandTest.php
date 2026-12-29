<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ConsoleCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'spaalita-test-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->directory);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_jwt_secret_is_written_once_unless_forced(): void
    {
        // Point the command at a throwaway .env, never the real one
        $this->app->useEnvironmentPath($this->directory);
        $env = $this->app->environmentFilePath();
        $this->assertStringStartsWith($this->directory, $env);
        File::put($env, "APP_NAME=Test\nJWT_SECRET=\n");

        $this->artisan('jwt:secret')->assertSuccessful();
        $first = File::get($env);
        $this->assertMatchesRegularExpression('/^JWT_SECRET=[0-9a-f]{64}$/m', $first);

        $this->artisan('jwt:secret')->assertSuccessful();
        $this->assertSame($first, File::get($env));

        $this->artisan('jwt:secret', ['--force' => true])->assertSuccessful();
        $this->assertNotSame($first, File::get($env));
    }

    public function test_jwt_secret_needs_an_env_file_unless_only_shown(): void
    {
        $this->app->useEnvironmentPath($this->directory);

        $this->artisan('jwt:secret')->assertFailed();
        $this->artisan('jwt:secret', ['--show' => true])->assertSuccessful();
        $this->assertFileDoesNotExist($this->app->environmentFilePath());
    }

    public function test_plain_passwords_are_hashed_and_hashes_are_left_alone(): void
    {
        $hash = Hash::make('kept');
        $hashed = User::factory()->create(['password' => $hash]);
        $plain = User::factory()->create(['password' => 'plain-text']);

        $this->artisan('users:hash-plain-passwords')->expectsOutput('Done. 1 password(s) hashed.')->assertSuccessful();

        $this->assertSame($hash, $hashed->fresh()->password);
        $this->assertTrue(Hash::check('plain-text', $plain->fresh()->password));
    }

    public function test_mongo_import_keeps_ids_and_can_be_run_again(): void
    {
        File::put($this->directory.'/categories.json', json_encode([[
            '_id' => ['$oid' => 'aaaaaaaaaaaaaaaaaaaaaaaa'],
            'name' => 'Skin',
            'slug' => 'skin',
            'createdAt' => ['$date' => '2024-01-02T03:04:05.000Z'],
            'children' => [['_id' => ['$oid' => 'bbbbbbbbbbbbbbbbbbbbbbbb'], 'name' => 'Toner', 'slug' => 'toner']],
        ]]));
        // Compass-style file name, newline-delimited
        File::put($this->directory.'/spa.products.json', json_encode([
            '_id' => ['$oid' => 'cccccccccccccccccccccccc'],
            'productName' => 'Cleanser',
            'sku' => 'CL-1',
            'price' => ['$numberDouble' => '12.5'],
            'qty' => ['$numberInt' => '3'],
            'categories' => [['$oid' => 'bbbbbbbbbbbbbbbbbbbbbbbb']],
        ]));

        $this->artisan('mongo:import', ['path' => $this->directory])->assertSuccessful();
        $this->artisan('mongo:import', ['path' => $this->directory])->assertSuccessful();

        $this->assertSame(2, Category::query()->count());
        $this->assertSame('aaaaaaaaaaaaaaaaaaaaaaaa', Category::query()->find('bbbbbbbbbbbbbbbbbbbbbbbb')->parent_id);

        $product = Product::query()->sole();
        $this->assertSame('cccccccccccccccccccccccc', $product->id);
        $this->assertSame(12.5, $product->price);
        $this->assertSame(['bbbbbbbbbbbbbbbbbbbbbbbb'], $product->categories->pluck('id')->all());
    }

    public function test_mongo_import_fails_clearly(): void
    {
        $this->artisan('mongo:import', ['path' => $this->directory.'/nope'])->assertFailed();
        $this->artisan('mongo:import', ['path' => $this->directory])->assertFailed();

        File::put($this->directory.'/roles.json', '[{broken');
        $this->artisan('mongo:import', ['path' => $this->directory])->assertFailed();
    }
}

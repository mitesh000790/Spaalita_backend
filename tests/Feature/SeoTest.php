<?php

namespace Tests\Feature;

use App\Models\SeoPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    private const MISSING = '0123456789abcdef01234567';

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'slug' => 'facials',
            'path' => '/facials/',
            'canonicalUrl' => 'https://spaalita.ca/facials/',
            'title' => 'Facials in Langford',
            'description' => 'Book a facial.',
            'h1' => 'Facials',
            'sections' => [['title' => 'Why', 'paragraphs' => ['Because.']]],
            'faqs' => [['question' => 'How long?', 'answer' => 'An hour.']],
        ];
    }

    public function test_the_migration_seeds_the_built_in_pages(): void
    {
        $this->assertDatabaseCount('seo_pages', 9);
        $this->getJson('/api/seo/pages')->assertOk()->assertJsonCount(9, 'data');
        $this->getJson('/api/seo/pages/waxing')->assertOk()->assertJsonPath('data.url', 'https://spaalita.ca/waxing/');
    }

    public function test_built_in_pages_are_served_when_the_table_is_empty(): void
    {
        SeoPage::query()->delete();

        $this->getJson('/api/seo/pages')->assertOk()->assertJsonCount(9, 'data');
        $this->getJson('/api/seo/pages/home')->assertOk()->assertJsonPath('data.path', '/');
        $this->getJson('/api/seo/pages/waxing')->assertOk()->assertJsonPath('data.url', 'https://spaalita.ca/waxing/');
        $this->getJson('/api/seo/pages/unknown')->assertNotFound()->assertJsonPath('message', 'SEO page not found');
    }

    public function test_admin_creates_shows_updates_and_deletes_a_page(): void
    {
        $admin = $this->asAdmin();

        $id = $this->postJson('/api/seo/admin/pages', $this->payload(), $admin)
            ->assertCreated()
            ->assertJsonPath('data.slug', 'facials')
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.robots', 'index, follow')
            ->json('data._id');

        $this->getJson("/api/seo/admin/pages/{$id}", $admin)->assertOk()->assertJsonPath('data.h1', 'Facials');
        $this->getJson('/api/seo/pages/facials')->assertOk()
            ->assertJsonPath('data.url', 'https://spaalita.ca/facials/')
            ->assertJsonPath('data.faqs.0.answer', 'An hour.');

        $this->putJson("/api/seo/admin/pages/{$id}", $this->payload(['title' => 'New title']), $admin)
            ->assertOk()->assertJsonPath('data.title', 'New title');

        $this->deleteJson("/api/seo/admin/pages/{$id}", [], $admin)->assertOk();
        $this->assertDatabaseCount('seo_pages', 9);
    }

    public function test_required_fields_and_limits_are_validated(): void
    {
        $admin = $this->asAdmin();
        $invalid = [
            ['slug' => ''],
            ['path' => null],
            ['canonicalUrl' => 'not a url'],
            ['title' => str_repeat('a', 61)],
            ['description' => str_repeat('a', 321)],
            ['h1' => ''],
            ['status' => 'draft'],
            ['faqs' => 'text'],
        ];

        foreach ($invalid as $overrides) {
            $this->postJson('/api/seo/admin/pages', $this->payload($overrides), $admin)
                ->assertStatus(400)
                ->assertJsonPath('message', 'Please provide all required SEO fields.');
        }

        $this->assertDatabaseCount('seo_pages', 9);
    }

    public function test_slug_and_path_are_unique(): void
    {
        $admin = $this->asAdmin();
        $this->postJson('/api/seo/admin/pages', $this->payload(), $admin)->assertCreated();

        $this->postJson('/api/seo/admin/pages', $this->payload(['path' => '/other/']), $admin)->assertStatus(409);
        $this->postJson('/api/seo/admin/pages', $this->payload(['slug' => 'other']), $admin)->assertStatus(409);

        $second = $this->postJson('/api/seo/admin/pages', $this->payload(['slug' => 'nails', 'path' => '/nails/']), $admin)
            ->assertCreated()->json('data._id');

        $this->putJson("/api/seo/admin/pages/{$second}", $this->payload(), $admin)->assertStatus(409);
    }

    public function test_admin_search_and_missing_pages(): void
    {
        $admin = $this->asAdmin();
        $this->postJson('/api/seo/admin/pages', $this->payload(), $admin)->assertCreated();

        $this->getJson('/api/seo/admin/pages?search=facial', $admin)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/seo/admin/pages?search=zzz', $admin)->assertOk()->assertJsonCount(0, 'data');

        $this->getJson('/api/seo/admin/pages/'.self::MISSING, $admin)->assertNotFound();
        $this->putJson('/api/seo/admin/pages/'.self::MISSING, $this->payload(), $admin)->assertNotFound();
        $this->deleteJson('/api/seo/admin/pages/'.self::MISSING, [], $admin)->assertNotFound();
    }

    public function test_an_inactive_page_is_not_served(): void
    {
        $this->postJson('/api/seo/admin/pages', $this->payload(['status' => 'inactive']), $this->asAdmin())->assertCreated();

        $this->getJson('/api/seo/pages/facials')->assertNotFound();
    }

    public function test_an_inactive_page_is_not_listed_publicly(): void
    {
        $this->postJson('/api/seo/admin/pages', $this->payload(['status' => 'inactive']), $this->asAdmin())->assertCreated();

        $this->assertNotContains('facials', $this->getJson('/api/seo/pages')->json('data.*.slug'));
    }

    public function test_hiding_every_page_does_not_bring_back_the_built_in_ones(): void
    {
        SeoPage::query()->update(['status' => 'inactive']);

        $this->getJson('/api/seo/pages')->assertOk()->assertJsonCount(0, 'data');
    }
}

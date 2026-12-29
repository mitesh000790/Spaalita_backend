<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Every endpoint that takes a record id answers 404, not a server error, for an
 * unknown or malformed id.
 */
class MissingRecordTest extends TestCase
{
    use RefreshDatabase;

    private const COUPON = ['code' => 'X', 'discountType' => 'fixed', 'discountValue' => 1, 'expiryDate' => '2099-01-01'];

    private const SEO = [
        'slug' => 's', 'path' => '/s/', 'canonicalUrl' => 'https://example.com/s', 'title' => 't', 'description' => 'd', 'h1' => 'h',
    ];

    /** "METHOD uri" => body needed to get past validation */
    private const ROUTES = [
        'GET api/users/{id}' => [],
        'PUT api/users/{id}' => ['city' => 'x'],
        'PUT api/users/{id}/addresses' => ['billing' => ['city' => 'x']],
        'DELETE api/users/{id}' => [],
        'GET api/products/{id}' => [],
        'PUT api/products/{id}' => [],
        'DELETE api/products/{id}' => [],
        'GET api/products/{id}/related' => [],
        'GET api/giftcards/{id}' => [],
        'PUT api/giftcards/{id}' => [],
        'DELETE api/giftcards/{id}' => [],
        'GET api/giftcards/{id}/related' => [],
        'GET api/services/{id}' => [],
        'PUT api/services/{id}' => [],
        'DELETE api/services/{id}' => [],
        'GET api/booking-policies/{id}' => [],
        'PUT api/booking-policies/{id}' => [],
        'DELETE api/booking-policies/{id}' => [],
        'GET api/monthly-special/{id}' => [],
        'PUT api/monthly-special/{id}' => [],
        'DELETE api/monthly-special/{id}' => [],
        'GET api/roles/{id}' => [],
        'PUT api/roles/{id}' => [],
        'DELETE api/roles/{id}' => [],
        'PUT api/orders/{id}/status' => ['status' => 'paid'],
        'PUT api/orders/{id}' => [],
        'DELETE api/orders/{id}' => [],
        'DELETE api/newsletter/{id}' => [],
        'DELETE api/gallery/{id}' => [],
        'GET api/coupon/{id}' => [],
        'PUT api/coupon/{id}' => self::COUPON,
        'DELETE api/coupon/{id}' => [],
        'GET api/category/{id}' => [],
        'PUT api/category/{id}' => [],
        'DELETE api/category/{id}' => [],
        'GET api/seo/admin/pages/{id}' => [],
        'PUT api/seo/admin/pages/{id}' => self::SEO,
        'DELETE api/seo/admin/pages/{id}' => [],
    ];

    /** Needs a file to get as far as the lookup: covered in GalleryRulesTest. */
    private const ELSEWHERE = ['PUT api/gallery/{id}'];

    public function test_every_route_with_an_id_is_listed(): void
    {
        $registered = [];

        foreach (Route::getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'api/') && str_contains($route->uri(), '{id}')) {
                $registered[] = $route->methods()[0].' '.$route->uri();
            }
        }

        $listed = [...array_keys(self::ROUTES), ...self::ELSEWHERE];
        sort($registered);
        sort($listed);

        $this->assertSame($listed, $registered);
    }

    /**
     * @return iterable<string, array{0: string, 1: array<string, mixed>}>
     */
    public static function routes(): iterable
    {
        foreach (self::ROUTES as $route => $body) {
            yield $route => [$route, $body];
        }
    }

    /**
     * @param  array<string, mixed>  $body
     */
    #[DataProvider('routes')]
    public function test_unknown_and_malformed_ids(string $route, array $body): void
    {
        [$method, $uri] = explode(' ', $route);
        $admin = $this->asAdmin();

        foreach (['0123456789abcdef01234567', 'not-an-id'] as $id) {
            $response = $this->json($method, '/'.str_replace('{id}', $id, $uri), $body, $admin);
            // Reading a category by a malformed id is reported as bad input
            $expected = $route === 'GET api/category/{id}' && $id === 'not-an-id' ? 400 : 404;

            $response->assertStatus($expected)->assertJsonStructure(['message']);
        }
    }
}

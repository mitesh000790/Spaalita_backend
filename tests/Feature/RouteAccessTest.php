<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Who may call each API route, for every module.
 *
 * A new route fails test_every_api_route_is_classified until it is added to one
 * of the lists below, so no endpoint can ship without an access rule.
 */
class RouteAccessTest extends TestCase
{
    use RefreshDatabase;

    private const ID = '0123456789abcdef01234567';

    private const ADMIN = [
        'POST api/users',
        'DELETE api/users/{id}',
        'GET api/users',
        'POST api/products',
        'PUT api/products/{id}',
        'DELETE api/products/{id}',
        'POST api/giftcards',
        'PUT api/giftcards/{id}',
        'DELETE api/giftcards/{id}',
        'POST api/services',
        'PUT api/services/{id}',
        'DELETE api/services/{id}',
        'POST api/booking-policies',
        'PUT api/booking-policies/{id}',
        'DELETE api/booking-policies/{id}',
        'POST api/monthly-special',
        'PUT api/monthly-special/{id}',
        'DELETE api/monthly-special/{id}',
        'POST api/roles',
        'PUT api/roles/{id}',
        'DELETE api/roles/{id}',
        'GET api/roles',
        'GET api/roles/{id}',
        'PUT api/orders/{id}/status',
        'PUT api/orders/{id}',
        'DELETE api/orders/{id}',
        'GET api/newsletter',
        'DELETE api/newsletter/{id}',
        'POST api/gallery/create',
        'PUT api/gallery/{id}',
        'DELETE api/gallery/{id}',
        'POST api/coupon',
        'PUT api/coupon/{id}',
        'GET api/coupon/{id}',
        'GET api/coupon',
        'DELETE api/coupon/{id}',
        'POST api/category',
        'PUT api/category/{id}',
        'DELETE api/category/{id}',
        'GET api/seo/admin/pages',
        'POST api/seo/admin/pages',
        'GET api/seo/admin/pages/{id}',
        'PUT api/seo/admin/pages/{id}',
        'DELETE api/seo/admin/pages/{id}',
        'PUT api/shipping',
        'GET api/dashboard',
    ];

    /** Any signed-in caller; the controller limits customers to their own records. */
    private const SIGNED_IN = [
        'PUT api/users/{id}',
        'PUT api/users/{id}/addresses',
        'GET api/users/{id}',
        'GET api/orders',
    ];

    private const PUBLIC = [
        'POST api/admin/login',
        'POST api/admin/logout',
        'POST api/users/login',
        'POST api/users/logout',
        'POST api/users/forgot-password',
        'POST api/users/reset-password/{token}',
        'GET api/products',
        'GET api/products/categories',
        'GET api/products/{id}',
        'GET api/products/{id}/related',
        'POST api/products/apply-coupon',
        'GET api/giftcards',
        'GET api/giftcards/categories',
        'GET api/giftcards/{id}',
        'GET api/giftcards/{id}/related',
        'GET api/services',
        'GET api/services/{id}',
        'GET api/booking-policies',
        'GET api/booking-policies/{id}',
        'GET api/monthly-special',
        'GET api/monthly-special/{id}',
        'POST api/orders',
        'POST api/orders/webhook',
        'POST api/contact',
        'POST api/newsletter/subscribe',
        'POST api/newsletter/unsubscribe',
        'GET api/gallery',
        'POST api/coupon/apply',
        'GET api/category',
        'GET api/category/{id}',
        'GET api/seo/pages',
        'GET api/seo/pages/{slug}',
        'GET api/shipping',
        'POST api/shipping/quote',
        'POST api/tax/quote',
    ];

    public function test_every_api_route_is_classified(): void
    {
        $registered = [];

        foreach (Route::getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'api/')) {
                $registered[] = $route->methods()[0].' '.$route->uri();
            }
        }

        $listed = [...self::ADMIN, ...self::SIGNED_IN, ...self::PUBLIC];
        sort($registered);
        sort($listed);

        $this->assertSame($listed, $registered);
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function adminRoutes(): iterable
    {
        foreach (self::ADMIN as $route) {
            yield $route => [$route];
        }
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function protectedRoutes(): iterable
    {
        foreach ([...self::ADMIN, ...self::SIGNED_IN] as $route) {
            yield $route => [$route];
        }
    }

    #[DataProvider('protectedRoutes')]
    public function test_guests_and_bad_tokens_are_refused(string $route): void
    {
        [$method, $uri] = $this->parts($route);

        $this->json($method, $uri)->assertStatus(401)
            ->assertJsonPath('message', 'No token provided, authorization denied');

        $this->json($method, $uri, [], ['Authorization' => 'Bearer not-a-token'])->assertStatus(401)
            ->assertJsonPath('message', 'Invalid or expired token');
    }

    #[DataProvider('adminRoutes')]
    public function test_customers_are_refused_on_admin_routes(string $route): void
    {
        [$method, $uri] = $this->parts($route);

        $this->json($method, $uri, [], $this->asUser(User::factory()->create()))
            ->assertStatus(403)
            ->assertJsonPath('message', 'Admin access required');
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function parts(string $route): array
    {
        [$method, $uri] = explode(' ', $route);

        return [$method, '/'.str_replace('{id}', self::ID, $uri)];
    }
}

<?php

namespace Tests\Feature;

use App\Models\GiftCard;
use App\Models\MonthlySpecial;
use App\Models\Order;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ListingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function paginatedRoutes(): iterable
    {
        foreach (['products', 'giftcards', 'services', 'monthly-special', 'users', 'coupon', 'newsletter', 'orders', 'category'] as $name) {
            yield $name => [$name];
        }
    }

    #[DataProvider('paginatedRoutes')]
    public function test_invalid_pagination_is_reported(string $name): void
    {
        $admin = $this->asAdmin();

        foreach (['page=abc', 'page=0', 'limit=abc'] as $query) {
            $this->getJson("/api/{$name}?{$query}", $admin)->assertStatus(500)->assertJsonPath('success', false);
        }
    }

    public function test_admin_lists_roles(): void
    {
        Role::query()->create(['name' => 'Editor']);

        $this->getJson('/api/roles', $this->asAdmin())->assertOk()->assertJsonPath('data.0.name', 'Editor');
    }

    public function test_a_monthly_special_is_read_by_id(): void
    {
        $special = MonthlySpecial::query()->create(['month' => 'June', 'image' => '/uploads/monthlySpecial/a.jpg']);

        $this->getJson("/api/monthly-special/{$special->id}")->assertOk()->assertJsonPath('data.month', 'June');
    }

    public function test_related_gift_cards_leave_out_the_card_itself_and_inactive_ones(): void
    {
        [$card, $other] = GiftCard::factory()->count(2)->create();
        GiftCard::factory()->create(['status' => 'inactive']);

        $this->getJson("/api/giftcards/{$card->id}/related")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0._id', $other->id);
    }

    public function test_orders_are_filtered_by_status(): void
    {
        Order::query()->create(['total_amount' => 10, 'status' => 'paid']);
        Order::query()->create(['total_amount' => 20, 'status' => 'pending']);

        $this->getJson('/api/orders?status=paid', $this->asAdmin())
            ->assertOk()->assertJsonPath('pagination.total', 1)->assertJsonPath('data.0.totalAmount', 10);
    }
}

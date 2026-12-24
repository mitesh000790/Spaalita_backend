<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\Product;
use App\Services\FlatRateShipping;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShippingTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_an_admin_can_set_the_flat_rate(): void
    {
        $this->getJson('/api/shipping')->assertOk()->assertJsonPath('data.flatRate', 0);
        $this->putJson('/api/shipping', ['flatRate' => 25])->assertUnauthorized();
        $this->withHeaders($this->asAdmin())->putJson('/api/shipping', ['flatRate' => -1])->assertStatus(400);
        $this->withHeaders($this->asAdmin())->putJson('/api/shipping', ['flatRate' => 25])->assertOk();
        $this->getJson('/api/shipping')->assertJsonPath('data.flatRate', 25);
    }

    public function test_the_quote_charges_only_carts_with_something_to_ship(): void
    {
        app(FlatRateShipping::class)->setRate(25);
        $shipped = Product::factory()->create();
        $emailed = Product::factory()->create(['shipping_required' => false]);
        Coupon::factory()->fixed(5)->create(['code' => 'SHIPFREE', 'allow_free_shipping' => true]);

        $this->postJson('/api/shipping/quote', ['productIds' => [$shipped->id, $emailed->id]])
            ->assertJsonPath('data.amountDue', 25);
        $this->postJson('/api/shipping/quote', ['productIds' => [$emailed->id]])
            ->assertJsonPath('data.amountDue', 0);
        $this->postJson('/api/shipping/quote', ['productIds' => [$shipped->id], 'couponCode' => 'shipfree'])
            ->assertJsonPath('data.freeShippingAmount', 25)
            ->assertJsonPath('data.amountDue', 0);
    }

    public function test_gift_cards_do_not_add_shipping(): void
    {
        app(FlatRateShipping::class)->setRate(25);
        $calls = [];
        $this->fakeStripe($calls);
        $giftCard = GiftCard::factory()->create(['price' => 50, 'shipping_required' => true]);
        $product = Product::factory()->create(['price' => 40]);

        $this->postJson('/api/shipping/quote', ['productIds' => [$giftCard->id]])
            ->assertJsonPath('data.amountDue', 0);
        $this->postJson('/api/shipping/quote', ['productIds' => [$giftCard->id, $product->id]])
            ->assertJsonPath('data.amountDue', 25);
        $this->postJson('/api/orders', [
            'items' => [['productId' => $giftCard->id, 'price' => 50, 'qty' => 1]],
            'totalAmount' => 50,
            'shippingAmount' => 0,
            'guestInfo' => ['name' => 'G'],
        ])->assertCreated()->assertJsonPath('data.totalAmount', 50);
        $this->assertSame(5000, $calls[0]['amount']);
    }

    public function test_checkout_charges_shipping_and_refuses_a_total_without_it(): void
    {
        app(FlatRateShipping::class)->setRate(25);
        $calls = [];
        $this->fakeStripe($calls);
        $product = Product::factory()->create(['price' => 40]);
        $order = [
            'items' => [['productId' => $product->id, 'price' => 40, 'qty' => 2]],
            'totalAmount' => 80,
            'guestInfo' => ['name' => 'G'],
        ];

        $this->postJson('/api/orders', $order)->assertStatus(409)
            ->assertJsonPath('cart.shippingAmount', 25)
            ->assertJsonPath('cart.totalAmount', 105);
        $this->assertSame([], $calls);

        $this->postJson('/api/orders', $order + ['shippingAmount' => 25])->assertCreated()
            ->assertJsonPath('data.shippingAmount', 25)
            ->assertJsonPath('data.totalAmount', 105);
        $this->assertSame(10500, $calls[0]['amount']);
        $this->assertSame(25.0, Order::query()->sole()->shipping_amount);
    }

    public function test_a_free_shipping_coupon_waives_the_rate(): void
    {
        app(FlatRateShipping::class)->setRate(25);
        $calls = [];
        $this->fakeStripe($calls);
        $product = Product::factory()->create(['price' => 40]);
        Coupon::factory()->fixed(5)->create(['code' => 'SHIPFREE', 'allow_free_shipping' => true]);

        $this->postJson('/api/orders', [
            'items' => [['productId' => $product->id, 'price' => 40, 'qty' => 1]],
            'totalAmount' => 40,
            'shippingAmount' => 0,
            'coupon' => ['code' => 'SHIPFREE', 'discountAmount' => 5],
            'guestInfo' => ['name' => 'G'],
        ])->assertCreated()
            ->assertJsonPath('data.totalAmount', 35)
            ->assertJsonPath('data.shippingAmount', 25)
            ->assertJsonPath('data.coupon.freeShippingAmount', 25);
    }
}

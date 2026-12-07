<?php

namespace Tests\Feature;

use App\Exceptions\CheckoutException;
use App\Models\GiftCard;
use App\Models\Product;
use App\Services\CheckoutPricing;
use App\Services\CouponCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductAvailableOptionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_options_are_returned_in_detail_and_catalog_responses(): void
    {
        $options = ['NUDE Refill Canister 3-Pack – $69.00', 'GOLDEN Refill Canister 3-Pack – $69.00'];
        $product = Product::factory()->create(['available_options' => $options]);

        $this->getJson("/api/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.availableOptions', $options);

        $this->getJson('/api/products?page=1&limit=10')
            ->assertOk()
            ->assertJsonPath('data.0.availableOptions', $options);

        $giftCard = GiftCard::factory()->create();

        $this->getJson("/api/giftcards/{$giftCard->id}")
            ->assertOk()
            ->assertJsonMissingPath('data.availableOptions');
    }

    public function test_checkout_records_the_selected_product_option(): void
    {
        $product = Product::factory()->create([
            'product_name' => 'Powder-Me SPF 30',
            'available_options' => ['NUDE Refill', 'GOLDEN Refill'],
        ]);

        $cart = (new CheckoutPricing(new CouponCalculator))->price([
            ['productId' => $product->id, 'option' => 'GOLDEN Refill', 'qty' => 1],
        ], null);

        $this->assertSame('Powder-Me SPF 30 - GOLDEN Refill', $cart->lines[0]['name']);
        $this->assertSame('GOLDEN Refill', $cart->lines[0]['option']);
    }

    public function test_checkout_rejects_products_with_options_when_none_is_selected(): void
    {
        $product = Product::factory()->create([
            'available_options' => ['NUDE Refill', 'GOLDEN Refill'],
        ]);

        $this->expectException(CheckoutException::class);
        $this->expectExceptionMessage("Choose an available option for {$product->product_name}.");

        (new CheckoutPricing(new CouponCalculator))->price([
            ['productId' => $product->id, 'qty' => 1],
        ], null);
    }

    public function test_checkout_rejects_an_option_not_offered_by_the_product(): void
    {
        $product = Product::factory()->create([
            'available_options' => ['NUDE Refill', 'GOLDEN Refill'],
        ]);

        $this->expectException(CheckoutException::class);
        $this->expectExceptionMessage("Choose an available option for {$product->product_name}.");

        (new CheckoutPricing(new CouponCalculator))->price([
            ['productId' => $product->id, 'option' => 'TANNED Refill', 'qty' => 1],
        ], null);
    }

    public function test_migration_moves_legacy_description_options_to_the_new_field(): void
    {
        $description = '<h4>Details</h4><p>Product details</p><h4>Available Options</h4><ul><li>NUDE Refill &ndash; $69.00</li><li>GOLDEN Refill &ndash; $69.00</li></ul>';
        $product = Product::factory()->create(['description' => $description]);
        $migration = require base_path('database/migrations/2026_12_07_000001_add_available_options_to_products_table.php');

        $migration->down();
        DB::table('products')->where('id', $product->id)->update(['description' => $description]);
        $migration->up();

        $updated = Product::query()->findOrFail($product->id);

        $this->assertSame(['NUDE Refill – $69.00', 'GOLDEN Refill – $69.00'], $updated->available_options);
        $this->assertStringNotContainsString('Available Options', $updated->description);

        $migration->down();
        $restoredDescription = DB::table('products')->where('id', $product->id)->value('description');

        $this->assertStringContainsString('<h4>Available Options</h4>', $restoredDescription);
    }
}

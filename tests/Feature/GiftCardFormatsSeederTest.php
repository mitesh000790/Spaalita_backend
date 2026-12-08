<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\GiftCard;
use Database\Seeders\GiftCardFormatsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GiftCardFormatsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_splits_each_active_denomination_and_can_be_run_again(): void
    {
        $category = Category::factory()->create();
        $giftCard = GiftCard::factory()->create([
            'product_name' => 'Gift Card $50',
            'sku' => 'GC-50',
            'price' => 50,
            'regular_price' => '55',
            'sale_price' => '50',
        ]);
        $giftCard->syncCategoriesInOrder([$category->id]);

        $seeder = new GiftCardFormatsSeeder;
        $seeder->run();
        $seeder->run();

        $this->assertSame(2, GiftCard::query()->count());

        $physical = GiftCard::query()->where('sku', 'GC-50-PHYSICAL')->firstOrFail();
        $electronic = GiftCard::query()->where('sku', 'GC-50-ELECTRONIC')->firstOrFail();

        $this->assertSame('Physical Gift Card $50', $physical->product_name);
        $this->assertSame('Electronic Gift Card $50', $electronic->product_name);
        $this->assertSame(50.0, $physical->price);
        $this->assertSame(50.0, $electronic->price);
        $this->assertSame('55', $electronic->regular_price);
        $this->assertSame('50', $electronic->sale_price);
        $this->assertSame(
            "<p>Purchase a physical gift card securely online, and we'll mail it to you or your loved one! Your card will be sent to the shipping address on the next business day by Canada Post Regular Mail.</p>",
            $physical->short_description,
        );
        $this->assertSame(
            "<p>Purchase an electronic gift card securely online, and we'll email it to you or your loved one! Your gift card will be sent by email within 24 hours of purchase, so it's perfect for last-minute gifts.</p>",
            $electronic->short_description,
        );
        $this->assertSame([$category->id], $physical->categories()->pluck('categories.id')->all());
        $this->assertSame([$category->id], $electronic->categories()->pluck('categories.id')->all());
    }

    public function test_it_leaves_inactive_gift_cards_out_of_the_customer_catalogue_unchanged(): void
    {
        $giftCard = GiftCard::factory()->create([
            'sku' => 'GC-OLD',
            'status' => 'inactive',
        ]);

        (new GiftCardFormatsSeeder)->run();

        $this->assertSame(1, GiftCard::query()->count());
        $this->assertSame('GC-OLD', $giftCard->fresh()->sku);
    }
}

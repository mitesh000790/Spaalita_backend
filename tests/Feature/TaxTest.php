<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\Product;
use App\Services\FlatRateShipping;
use App\Services\TaxCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaxTest extends TestCase
{
    use RefreshDatabase;

    public function test_provinces_are_read_from_codes_and_names(): void
    {
        $tax = new TaxCalculator;

        $this->assertSame('ON', $tax->provinceCode(' on '));
        $this->assertSame('BC', $tax->provinceCode('British Columbia'));
        $this->assertSame('QC', $tax->provinceCode('Québec'));
        $this->assertSame('PE', $tax->provinceCode('P.E.I.'));
        $this->assertNull($tax->provinceCode('California'));
        $this->assertSame(1300, $tax->taxInCents(10000, 'ON'));
        $this->assertSame(1400, $tax->taxInCents(10000, 'NS'));
        $this->assertSame(1200, $tax->taxInCents(10000, 'BC'));
        $this->assertSame(1100, $tax->taxInCents(10000, 'SK'));
        $this->assertSame(1200, $tax->taxInCents(10000, 'MB'));
        $this->assertSame(1498, $tax->taxInCents(10000, 'QC'));
        $this->assertSame(500, $tax->taxInCents(10000, 'AB'));
        $this->assertSame(14.975, $tax->rate('QC'));
    }

    public function test_the_quote_taxes_only_taxable_items_and_shipping(): void
    {
        app(FlatRateShipping::class)->setRate(25);
        $taxed = Product::factory()->create(['price' => 100, 'tax_status' => 'taxable', 'shipping_taxable' => true]);
        $untaxed = Product::factory()->create(['price' => 50]);
        $giftCard = GiftCard::factory()->create(['price' => 40, 'tax_status' => 'taxable']);
        $items = array_map(fn ($item) => ['productId' => $item->id, 'qty' => 1], [$taxed, $untaxed, $giftCard]);

        // 13% of 100 + 25 shipping
        $this->postJson('/api/tax/quote', ['items' => $items, 'shippingAddress' => ['state' => 'ON']])
            ->assertOk()
            ->assertJsonPath('data.taxAmount', 16.25)
            ->assertJsonPath('data.totalAmount', 231.25);
        $this->postJson('/api/tax/quote', ['items' => $items])
            ->assertStatus(400)->assertJsonPath('code', 'PROVINCE_REQUIRED');
        $this->postJson('/api/tax/quote', ['items' => $items, 'shippingAddress' => ['country' => 'US', 'state' => 'NY']])
            ->assertJsonPath('data.taxAmount', 0);
    }

    public function test_the_quote_lists_gst_and_pst_separately(): void
    {
        $product = Product::factory()->create(['price' => 100, 'tax_status' => 'taxable']);
        $items = [['productId' => $product->id, 'qty' => 1]];

        $this->postJson('/api/tax/quote', ['items' => $items, 'shippingAddress' => ['state' => 'BC']])
            ->assertJsonPath('data.taxes', [['name' => 'GST', 'rate' => 5, 'amount' => 5], ['name' => 'PST', 'rate' => 7, 'amount' => 7]])
            ->assertJsonPath('data.taxAmount', 12);
        $this->postJson('/api/tax/quote', ['items' => $items, 'shippingAddress' => ['state' => 'ON']])
            ->assertJsonPath('data.taxes', [['name' => 'HST', 'rate' => 13, 'amount' => 13]]);
    }

    public function test_the_discount_reduces_the_taxable_amount(): void
    {
        $taxed = Product::factory()->create(['price' => 100, 'tax_status' => 'taxable']);
        $untaxed = Product::factory()->create(['price' => 100]);
        Coupon::factory()->fixed(20)->create(['code' => 'TWENTY']);

        // Half of the discount belongs to the taxable line: 13% of 90
        $this->postJson('/api/tax/quote', [
            'items' => [['productId' => $taxed->id, 'qty' => 1], ['productId' => $untaxed->id, 'qty' => 1]],
            'coupon' => ['code' => 'TWENTY'],
            'billingAddress' => ['state' => 'Ontario'],
            'shippingAddress' => ['state' => 'Ontario'],
        ])->assertJsonPath('data.taxAmount', 11.7)->assertJsonPath('data.totalAmount', 191.7);
    }

    public function test_checkout_charges_and_stores_the_tax(): void
    {
        $calls = [];
        $this->fakeStripe($calls);
        $product = Product::factory()->create(['price' => 100, 'tax_status' => 'taxable']);
        $order = [
            'items' => [['productId' => $product->id, 'price' => 100, 'qty' => 1]],
            'totalAmount' => 100,
            'shippingAddress' => ['state' => 'NS', 'country' => 'Canada'],
            'guestInfo' => ['name' => 'G'],
        ];

        $this->postJson('/api/orders', $order)->assertStatus(409)->assertJsonPath('cart.taxAmount', 14);
        $this->assertSame([], $calls);

        $this->postJson('/api/orders', $order + ['taxAmount' => 14])->assertCreated()
            ->assertJsonPath('data.taxAmount', 14)
            ->assertJsonPath('data.totalAmount', 114);
        $this->assertSame(11400, $calls[0]['amount']);
        $this->assertSame('NS', Order::query()->sole()->tax_province);
    }
}

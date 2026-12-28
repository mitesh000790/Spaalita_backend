<?php

namespace App\Services;

use App\Exceptions\CheckoutException;
use App\Models\CatalogItem;
use App\Models\Coupon;
use App\Models\GiftCard;
use App\Models\Product;
use App\Support\Js;

/**
 * Prices a checkout from the catalogue, so the amount charged never comes
 * from the browser: each line takes the product's / gift card's current
 * price, and the coupon discount is calculated again on the server.
 *
 * The shop still sends the prices and total it displayed; when they differ
 * from the catalogue (a price or the coupon changed since the cart was
 * filled, or the request was tampered with) the order is refused with the
 * up-to-date cart, so the customer is never charged an amount they did not see.
 */
class CheckoutPricing
{
    /** Most units of one item in a single order */
    public const MAX_QTY = 1000;

    /** Stripe's minimum charge for CAD and USD: $0.50 */
    public const MINIMUM_CHARGE_CENTS = 50;

    public function __construct(
        private readonly CouponCalculator $calculator,
        private readonly FlatRateShipping $shipping = new FlatRateShipping,
        private readonly TaxCalculator $tax = new TaxCalculator,
    ) {}

    /**
     * @param  list<mixed>  $items  order lines sent by the shop ({productId, name, price, qty, image})
     * @param  mixed  $coupon  {code, discountAmount} sent by the shop, or null
     * @param  mixed  $shippingAddress  {state, country} sent by the shop, or null
     * @param  mixed  $billingAddress  {state, country} sent by the shop, or null
     *
     * @throws CheckoutException
     */
    public function price(array $items, mixed $coupon, mixed $shippingAddress = null, mixed $billingAddress = null): PricedCart
    {
        $items = array_values($items);
        $catalog = $this->catalogItems($items);
        $lines = [];
        $subtotalCents = 0;

        foreach ($items as $index => $item) {
            $line = $this->line($item, $index, $catalog);
            $subtotalCents += (int) round($line['price'] * 100) * $line['qty'];
            $lines[] = $line;
        }

        $subtotal = $subtotalCents / 100;
        $shippingAmount = $this->shipping->amountFor(array_column($lines, 'item'));
        [$couponModel, $discount, $freeShipping, $discountedLines] = $this->applyCoupon($coupon, $lines, $shippingAmount);

        $taxableCents = $this->taxableCents($lines, $discount, $discountedLines, max(0.0, $shippingAmount - $freeShipping));
        // Goods are taxed where they are delivered; with nothing to ship, where the customer is billed
        $address = $shippingAmount > 0 || self::needsShipping($lines)
            ? (self::hasProvince($shippingAddress) ? $shippingAddress : $billingAddress)
            : (self::hasProvince($billingAddress) ? $billingAddress : $shippingAddress);
        [$taxAmount, $taxRate, $province, $taxes] = $this->taxFor($taxableCents, $address);

        $cart = new PricedCart($lines, $subtotal, $couponModel, $discount, $shippingAmount, $freeShipping, $taxAmount, $taxRate, $province, $taxes);

        if ($cart->totalInCents() < self::MINIMUM_CHARGE_CENTS) {
            throw new CheckoutException('The order total must be at least $0.50.', CheckoutException::AMOUNT_TOO_SMALL);
        }

        return $cart;
    }

    /**
     * Refuse the order when the total the shop displayed is not the amount
     * that would be charged. The shop sends the items' subtotal, the coupon
     * discount, the shipping it showed (after any free shipping) and the tax.
     *
     * @param  list<mixed>  $items  order lines sent by the shop
     *
     * @throws CheckoutException
     */
    public function assertShopTotalMatches(PricedCart $cart, array $items, mixed $shopSubtotal, mixed $coupon, mixed $shopShipping = null, mixed $shopTax = null): void
    {
        $shopDiscount = Js::truthy($coupon) ? (self::field($coupon, 'discountAmount') ?? 0) : 0;
        $shopTotal = (float) (Js::toNumber($shopSubtotal) ?? NAN) - (float) (Js::toNumber($shopDiscount) ?? NAN);
        $shopShipping = (float) (Js::toNumber($shopShipping) ?? NAN);
        $shopTax = (float) (Js::toNumber($shopTax) ?? NAN);
        $shopTotalCents = is_finite($shopTotal) && is_finite($shopShipping) && is_finite($shopTax)
            ? (int) max(0, round($shopTotal * 100)) + (int) round($shopShipping * 100) + (int) round($shopTax * 100)
            : null;

        if ($shopTotalCents === $cart->totalInCents()) {
            return;
        }

        throw new CheckoutException(
            $this->changeMessage($cart, array_values($items), $shopDiscount, $shopShipping, $shopTax),
            CheckoutException::CART_CHANGED,
            409,
            ['cart' => $cart->toArray()],
        );
    }

    /**
     * The part of the order sales tax applies to, in cents: taxable products after
     * their share of the coupon discount, plus shipping when a shipped item has
     * taxable shipping. Gift cards are not taxed when sold.
     *
     * @param  list<array{item: CatalogItem, price: float, qty: int}>  $lines
     * @param  list<int>  $discountedLines
     */
    private function taxableCents(array $lines, float $discount, array $discountedLines, float $shippingDue): int
    {
        $taxable = 0;
        $discounted = 0;
        $taxableDiscounted = 0;
        $shippingTaxable = false;

        foreach ($lines as $index => $line) {
            $item = $line['item'];

            if ($item instanceof GiftCard) {
                $isTaxable = false;
            } else {
                $isTaxable = $item->tax_status === 'taxable';
                $shippingTaxable = $shippingTaxable || ($item->shipping_required !== false && $item->shipping_taxable === true);
            }

            $cents = (int) round($line['price'] * 100) * $line['qty'];
            $taxable += $isTaxable ? $cents : 0;

            if (in_array($index, $discountedLines, true)) {
                $discounted += $cents;
                $taxableDiscounted += $isTaxable ? $cents : 0;
            }
        }

        if ($discounted > 0) {
            $taxable -= (int) round(min($discounted, round($discount * 100)) * $taxableDiscounted / $discounted);
        }

        return max(0, $taxable) + ($shippingTaxable ? (int) round($shippingDue * 100) : 0);
    }

    /**
     * @return array{0: float, 1: float|null, 2: string|null, 3: list<array{name: string, rate: float, cents: int}>} tax, rate in percent, province, each tax
     *
     * @throws CheckoutException when tax applies and the province is unknown
     */
    private function taxFor(int $taxableCents, mixed $address): array
    {
        if ($taxableCents <= 0 || ! $this->tax->isCanada(self::field($address, 'country'))) {
            return [0.0, null, null, []];
        }

        $province = $this->tax->provinceCode(self::field($address, 'state'));

        if ($province === null) {
            throw new CheckoutException('Select your province so tax can be calculated.', CheckoutException::PROVINCE_REQUIRED);
        }

        $taxes = $this->tax->breakdown($taxableCents, $province);

        return [array_sum(array_column($taxes, 'cents')) / 100, $this->tax->rate($province), $province, $taxes];
    }

    private static function hasProvince(mixed $address): bool
    {
        $state = self::field($address, 'state');

        return is_string($state) && trim($state) !== '';
    }

    /**
     * @param  list<array{item: CatalogItem}>  $lines
     */
    private static function needsShipping(array $lines): bool
    {
        foreach ($lines as $line) {
            if (! $line['item'] instanceof GiftCard && $line['item']->shipping_required !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Active products and gift cards referenced by the lines, by id.
     *
     * @param  list<mixed>  $items
     * @return array<string, CatalogItem>
     */
    private function catalogItems(array $items): array
    {
        $ids = [];

        foreach ($items as $item) {
            $id = self::field($item, 'productId');

            if (is_string($id) && $id !== '') {
                $ids[$id] = true;
            }
        }

        if ($ids === []) {
            return [];
        }

        $ids = array_keys($ids);

        return GiftCard::query()->notInactive()->whereIn('id', $ids)->get()->keyBy('id')->all()
            + Product::query()->notInactive()->whereIn('id', $ids)->get()->keyBy('id')->all();
    }

    /**
     * @param  array<string, CatalogItem>  $catalog
     * @return array{item: CatalogItem, name: string, price: float, qty: int, image: mixed, option: mixed}
     */
    private function line(mixed $item, int $index, array $catalog): array
    {
        if (! is_array($item) || ($item !== [] && array_is_list($item))) {
            throw new CheckoutException('Your cart contains an invalid item. Please remove it and try again.', CheckoutException::ITEM_UNAVAILABLE, 400, ['itemIndex' => $index]);
        }

        $productId = $item['productId'] ?? null;
        $catalogItem = is_string($productId) ? ($catalog[$productId] ?? null) : null;
        $price = $catalogItem?->checkoutPrice() ?? 0.0;
        $option = $item['option'] ?? null;
        $availableOptions = $catalogItem instanceof Product ? ($catalogItem->available_options ?? []) : [];

        if ($catalogItem === null || $price <= 0) {
            throw new CheckoutException(
                self::itemLabel($item['name'] ?? null).' is no longer available. Please remove it from your cart and try again.',
                CheckoutException::ITEM_UNAVAILABLE,
                400,
                ['itemIndex' => $index, 'productId' => is_string($productId) ? $productId : null],
            );
        }

        if (
            (count($availableOptions) > 1 && (! is_string($option) || ! in_array($option, $availableOptions, true)))
            || ($option !== null && $option !== '' && ! in_array($option, $availableOptions, true))
        ) {
            throw new CheckoutException(
                "Choose an available option for {$catalogItem->product_name}.",
                CheckoutException::ITEM_UNAVAILABLE,
                400,
                ['itemIndex' => $index, 'productId' => $catalogItem->id, 'option' => $option],
            );
        }

        $qty = Js::toNumber($item['qty'] ?? null);

        if ($qty === null || ! is_finite((float) $qty) || floor((float) $qty) !== (float) $qty || $qty < 1 || $qty > self::MAX_QTY) {
            throw new CheckoutException(
                'Please enter a quantity between 1 and '.self::MAX_QTY.' for '.$catalogItem->product_name.'.',
                CheckoutException::INVALID_QUANTITY,
                400,
                ['itemIndex' => $index, 'productId' => $catalogItem->id],
            );
        }

        return [
            'item' => $catalogItem,
            'name' => (string) $catalogItem->product_name.($option ? ' - '.$option : ''),
            'price' => $price,
            'qty' => (int) $qty,
            'image' => $item['image'] ?? null,
            'option' => $option,
        ];
    }

    /**
     * The coupon the shop applied, checked and calculated again on the cart's
     * catalogue prices.
     *
     * Lines are matched by product only: coupon category restrictions cannot
     * be set in the admin panel and the shop sends no category, so this is
     * the same result the cart's /coupon/apply call showed.
     *
     * @param  list<array{item: CatalogItem, price: float, qty: int}>  $lines
     * @return array{0: Coupon|null, 1: float, 2: float, 3: list<int>} coupon, discount, waived shipping, discounted lines
     */
    private function applyCoupon(mixed $coupon, array $lines, float $shippingAmount): array
    {
        $code = Js::truthy($coupon) ? self::field($coupon, 'code') : null;

        if (! is_string($code) || trim($code) === '') {
            return [null, 0.0, 0.0, []];
        }

        $model = Coupon::query()
            ->with(Coupon::PRODUCT_RELATIONS)
            ->where('code', mb_strtoupper(trim($code)))
            ->where('status', 'active')
            ->first();

        if ($model === null) {
            throw new CheckoutException('Coupon not found or inactive', CheckoutException::COUPON_INVALID);
        }

        $result = $this->calculator->calculate($model, array_map(fn (array $line) => [
            'productId' => $line['item']->id,
            'price' => $line['price'],
            'qty' => $line['qty'],
            'category' => '',
        ], $lines), $shippingAmount);

        if ($result->error !== null) {
            throw new CheckoutException($result->error, CheckoutException::COUPON_INVALID);
        }

        return [$model, $result->discountAmount, (float) $result->freeShippingAmount, $result->eligibleLines];
    }

    /**
     * What changed between the shop's cart and the catalogue, for the customer.
     *
     * @param  list<mixed>  $items
     */
    private function changeMessage(PricedCart $cart, array $items, mixed $shopDiscount, float $shopShipping, float $shopTax): string
    {
        $changes = [];

        foreach ($cart->lines as $index => $line) {
            $shopPrice = Js::toNumber(self::field($items[$index] ?? null, 'price'));

            if ($shopPrice === null || (int) round($shopPrice * 100) !== (int) round($line['price'] * 100)) {
                $changes[] = "The price of {$line['name']} is now ".self::money($line['price']).'.';
            }
        }

        $shopDiscount = Js::toNumber($shopDiscount);

        if ($shopDiscount === null || (int) round($shopDiscount * 100) !== (int) round($cart->discountAmount * 100)) {
            $changes[] = $cart->coupon === null
                ? 'No coupon discount applies to this order.'
                : "Your {$cart->coupon->code} discount is now ".self::money($cart->discountAmount).'.';
        }

        if (! is_finite($shopShipping) || (int) round($shopShipping * 100) !== (int) round($cart->shippingDue() * 100)) {
            $changes[] = 'Shipping is now '.self::money($cart->shippingDue()).'.';
        }

        if (! is_finite($shopTax) || (int) round($shopTax * 100) !== (int) round($cart->taxAmount * 100)) {
            $changes[] = 'Tax is now '.self::money($cart->taxAmount).'.';
        }

        $changes[] = 'Your cart has been updated: please check the new total ('.self::money($cart->total()).') and place your order again.';

        return implode(' ', $changes);
    }

    private static function money(float $amount): string
    {
        return '$'.number_format($amount, 2);
    }

    private static function itemLabel(mixed $name): string
    {
        return is_string($name) && trim($name) !== '' ? trim($name) : 'An item in your cart';
    }

    private static function field(mixed $object, string $key): mixed
    {
        return is_array($object) ? ($object[$key] ?? null) : null;
    }
}

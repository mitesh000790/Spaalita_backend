<?php

namespace App\Services;

use App\Models\CatalogItem;
use App\Models\GiftCard;
use Illuminate\Support\Facades\DB;

/**
 * One flat shipping rate per order, set in the admin panel. It is charged when
 * at least one item in the cart has to be shipped. Gift cards never add it.
 */
class FlatRateShipping
{
    private const KEY = 'shipping.flat_rate';

    /** The configured rate in dollars; 0 (free) until an admin sets one. */
    public function rate(): float
    {
        return (float) DB::table('settings')->where('key', self::KEY)->value('value');
    }

    public function setRate(float $rate): void
    {
        DB::table('settings')->updateOrInsert(['key' => self::KEY], ['value' => number_format($rate, 2, '.', '')]);
    }

    /**
     * @param  iterable<CatalogItem>  $items
     */
    public function amountFor(iterable $items): float
    {
        foreach ($items as $item) {
            if (! $item instanceof GiftCard && $item->shipping_required !== false) {
                return $this->rate();
            }
        }

        return 0.0;
    }
}

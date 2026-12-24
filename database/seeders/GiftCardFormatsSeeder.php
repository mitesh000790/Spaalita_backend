<?php

namespace Database\Seeders;

use App\Models\GiftCard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class GiftCardFormatsSeeder extends Seeder
{
    private const PHYSICAL_DESCRIPTION = "Purchase a physical gift card securely online, and we'll mail it to you or your loved one! Your card will be sent to the shipping address on the next business day by Canada Post Regular Mail.";

    private const ELECTRONIC_DESCRIPTION = "Purchase an electronic gift card securely online, and we'll email it to you or your loved one! Your gift card will be sent by email within 24 hours of purchase, so it's perfect for last-minute gifts.";

    public function run(): void
    {
        DB::transaction(function (): void {
            GiftCard::query()
                ->notInactive()
                ->with('categories')
                ->get()
                ->filter(fn (GiftCard $giftCard): bool => ! preg_match('/-(PHYSICAL|ELECTRONIC)$/i', $giftCard->sku))
                ->each(fn (GiftCard $giftCard) => $this->splitGiftCard($giftCard));
        });
    }

    private function splitGiftCard(GiftCard $giftCard): void
    {
        $physicalSku = $giftCard->sku.'-PHYSICAL';
        $electronicSku = $giftCard->sku.'-ELECTRONIC';

        if (strlen($physicalSku) > 255 || strlen($electronicSku) > 255) {
            throw new RuntimeException("Gift card SKU '{$giftCard->sku}' is too long to add a format suffix.");
        }

        if (GiftCard::query()->whereIn('sku', [$physicalSku, $electronicSku])->exists()) {
            throw new RuntimeException("A format SKU already exists for gift card '{$giftCard->sku}'.");
        }

        $categories = $giftCard->categories->modelKeys();
        $baseName = preg_replace('/^(physical|electronic)\s+/i', '', $giftCard->product_name);

        $electronic = $giftCard->replicate();
        $electronic->sku = $electronicSku;
        $electronic->shipping_required = false;
        $electronic->product_name = 'Electronic '.$baseName;
        $electronic->description = $this->descriptionHtml(self::ELECTRONIC_DESCRIPTION);
        $electronic->short_description = $electronic->description;
        $electronic->save();
        $electronic->syncCategoriesInOrder($categories);

        $giftCard->sku = $physicalSku;
        $giftCard->product_name = 'Physical '.$baseName;
        $giftCard->description = $this->descriptionHtml(self::PHYSICAL_DESCRIPTION);
        $giftCard->short_description = $giftCard->description;
        $giftCard->save();
    }

    private function descriptionHtml(string $description): string
    {
        return '<p>'.$description.'</p>';
    }
}

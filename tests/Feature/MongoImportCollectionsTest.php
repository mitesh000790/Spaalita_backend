<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The collections not covered by ConsoleCommandTest.
 */
class MongoImportCollectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_other_collection_is_imported(): void
    {
        Storage::fake('uploads');
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'spaalita-import-'.bin2hex(random_bytes(6));
        File::makeDirectory($directory);

        $id = fn (string $letter) => ['$oid' => str_repeat($letter, 24)];
        $files = [
            'giftcards' => ['_id' => $id('1'), 'productName' => 'Card', 'sku' => 'G1', 'price' => 50],
            'admins' => ['_id' => $id('2'), 'username' => 'boss', 'email' => 'boss@example.com', 'password' => Hash::make('pw')],
            'users' => ['_id' => $id('3'), 'userName' => 'jo', 'email' => 'jo@example.com', 'billing' => ['city' => 'Langford']],
            'coupons' => ['_id' => $id('4'), 'code' => 'OLD', 'discountType' => 'fixed', 'discountValue' => 5, 'products' => [str_repeat('1', 24)], 'productsModel' => ['GiftCard']],
            'orders' => ['_id' => $id('5'), 'user' => $id('3'), 'totalAmount' => 50, 'items' => [['name' => 'Card', 'qty' => 1, 'price' => 50]], 'shippingAddress' => ['city' => 'Langford']],
            'services' => ['_id' => $id('6'), 'serviceName' => 'Massage'],
            'bookingpolicies' => ['_id' => $id('7'), 'title' => 'Policy'],
            'monthlyspecials' => ['_id' => $id('8'), 'month' => 'May', 'image' => 'data:image/png;base64,'.base64_encode(self::pngBytes())],
            'roles' => ['_id' => $id('9'), 'name' => 'Editor'],
            'contacts' => ['_id' => $id('a'), 'name' => 'Jo', 'email' => 'jo@example.com'],
            'galleries' => ['_id' => $id('b'), 'url' => '/uploads/gallery/x.jpg'],
        ];

        try {
            foreach ($files as $name => $document) {
                File::put("{$directory}/{$name}.json", json_encode([$document]));
            }

            $this->artisan('mongo:import', ['path' => $directory])->assertSuccessful();
        } finally {
            File::deleteDirectory($directory);
        }

        foreach (['gift_cards', 'admins', 'users', 'coupons', 'orders', 'services', 'booking_policies', 'monthly_specials', 'roles', 'contacts', 'galleries'] as $table) {
            $this->assertDatabaseCount($table, 1);
        }

        $this->assertTrue(Hash::check('pw', Admin::query()->sole()->password));
        $this->assertSame('Langford', User::query()->sole()->billingAddress->city);
        $this->assertSame('GiftCard', Coupon::query()->sole()->productLinks->sole()->productable_type);
        $this->assertSame(1, Order::query()->sole()->items->count());
        $this->assertCount(1, Storage::disk('uploads')->files('monthlySpecial'));
    }
}

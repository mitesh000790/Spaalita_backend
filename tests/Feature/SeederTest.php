<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_twice_creates_each_record_once(): void
    {
        $this->seed(DatabaseSeeder::class);
        $first = $this->counts();
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($first, $this->counts());
        $this->assertSame(1, $first['admins']);
        $this->assertSame(1, $first['orders']);
    }

    public function test_seeded_accounts_can_sign_in_and_the_product_is_categorised(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(Admin::query()->sole()->is_active);
        $this->assertTrue(Hash::check('User@123', User::query()->where('user_name', 'user1')->sole()->password));
        $this->postJson('/api/users/login', ['email' => 'user1@example.com', 'password' => 'User@123'])->assertOk();
        $this->assertSame(2, Product::query()->where('sku', 'JI11812')->sole()->categories()->count());
    }

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        return [
            'admins' => Admin::query()->count(),
            'categories' => Category::query()->count(),
            'products' => Product::query()->count(),
            'users' => User::query()->count(),
            'orders' => Order::query()->count(),
        ];
    }
}

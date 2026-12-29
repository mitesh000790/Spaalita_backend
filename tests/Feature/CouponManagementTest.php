<?php

namespace Tests\Feature;

use App\Models\Coupon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponManagementTest extends TestCase
{
    use RefreshDatabase;

    private const MISSING = '0123456789abcdef01234567';

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return $overrides + ['code' => 'save5', 'discountType' => 'fixed', 'discountValue' => 5, 'expiryDate' => now()->addYear()->toDateString()];
    }

    public function test_list_search_update_and_delete(): void
    {
        $admin = $this->asAdmin();
        Coupon::factory()->create(['code' => 'OTHER']);
        $coupon = Coupon::factory()->create(['code' => 'OLD']);

        $this->getJson('/api/coupon', $admin)->assertOk()
            ->assertJsonPath('pagination.total', 2)->assertJsonPath('pagination.limit', 20);
        $this->getJson('/api/coupon?search=old', $admin)->assertOk()->assertJsonPath('pagination.total', 1);

        $this->putJson("/api/coupon/{$coupon->id}", $this->payload(['status' => 'inactive']), $admin)
            ->assertOk()->assertJsonPath('data.code', 'SAVE5')->assertJsonPath('data.status', 'inactive');

        $this->deleteJson("/api/coupon/{$coupon->id}", [], $admin)->assertOk();
        $this->assertDatabaseCount('coupons', 1);
    }

    public function test_rejections(): void
    {
        $admin = $this->asAdmin();
        Coupon::factory()->create(['code' => 'TAKEN']);
        $coupon = Coupon::factory()->create(['code' => 'MINE']);

        $this->postJson('/api/coupon', $this->payload(['code' => 'taken']), $admin)->assertStatus(409);
        $this->putJson("/api/coupon/{$coupon->id}", $this->payload(['code' => 'taken']), $admin)->assertStatus(409);
        $this->putJson("/api/coupon/{$coupon->id}", $this->payload(['discountType' => 'bogus']), $admin)->assertStatus(500);
        $this->postJson('/api/coupon', $this->payload(['discountValue' => 'abc']), $admin)->assertStatus(500);

        $this->getJson('/api/coupon/'.self::MISSING, $admin)->assertNotFound();
        $this->putJson('/api/coupon/'.self::MISSING, $this->payload(), $admin)->assertNotFound();
        $this->deleteJson('/api/coupon/'.self::MISSING, [], $admin)->assertNotFound();

        $this->assertSame('MINE', $coupon->fresh()->code);
    }
}

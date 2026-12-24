<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\GiftCard;
use App\Models\Product;
use App\Services\FlatRateShipping;
use App\Support\Js;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class ShippingController extends Controller
{
    private const MAX_RATE = 10000;

    public function __construct(private readonly FlatRateShipping $shipping) {}

    /**
     * GET /api/shipping
     */
    public function show(): JsonResponse
    {
        try {
            return response()->json(['success' => true, 'data' => ['flatRate' => Js::number($this->shipping->rate())]]);
        } catch (Throwable $exception) {
            return $this->serverError('Error fetching shipping settings', $exception);
        }
    }

    /**
     * PUT /api/shipping (admin). Body: {flatRate}
     */
    public function update(Request $request): JsonResponse
    {
        try {
            $rate = $request->input('flatRate');

            if (! is_numeric($rate) || $rate < 0 || $rate > self::MAX_RATE) {
                return response()->json(['success' => false, 'message' => 'Enter a shipping rate between 0 and '.self::MAX_RATE], 400);
            }

            $this->shipping->setRate((float) $rate);

            return response()->json([
                'success' => true,
                'message' => 'Shipping rate updated successfully',
                'data' => ['flatRate' => Js::number($this->shipping->rate())],
            ]);
        } catch (Throwable $exception) {
            return $this->serverError('Error updating shipping settings', $exception);
        }
    }

    /**
     * POST /api/shipping/quote - the shipping the shop should show for a cart.
     * Body: {productIds: [], couponCode?}. Checkout calculates it again itself.
     */
    public function quote(Request $request): JsonResponse
    {
        try {
            $ids = array_values(array_filter((array) $request->input('productIds', []), 'is_string'));
            $items = GiftCard::query()->notInactive()->whereIn('id', $ids)->get()
                ->concat(Product::query()->notInactive()->whereIn('id', $ids)->get());
            $amount = $this->shipping->amountFor($items);

            $code = $request->input('couponCode');
            $freeShipping = is_string($code) && trim($code) !== '' && Coupon::query()
                ->where('code', mb_strtoupper(trim($code)))
                ->where('status', 'active')
                ->where('allow_free_shipping', true)
                ->exists();

            return response()->json(['success' => true, 'data' => [
                'shippingAmount' => Js::number($amount),
                'freeShippingAmount' => Js::number($freeShipping ? $amount : 0.0),
                'amountDue' => Js::number($freeShipping ? 0.0 : $amount),
            ]]);
        } catch (Throwable $exception) {
            return $this->serverError('Error calculating shipping', $exception);
        }
    }
}

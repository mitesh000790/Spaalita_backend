<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CheckoutException;
use App\Http\Controllers\Controller;
use App\Services\CheckoutPricing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class TaxController extends Controller
{
    /**
     * POST /api/tax/quote - the priced cart, tax included, that the shop should
     * show. Body: {items: [{productId, qty, option?}], coupon?: {code},
     * shippingAddress?: {state, country}, billingAddress?: {state, country}}.
     * Checkout calculates it again itself.
     */
    public function quote(Request $request, CheckoutPricing $pricing): JsonResponse
    {
        try {
            $items = $request->input('items');

            if (! is_array($items) || $items === []) {
                return response()->json(['success' => false, 'message' => 'Items are required'], 400);
            }

            $cart = $pricing->price(
                array_values($items),
                $request->input('coupon'),
                $request->input('shippingAddress'),
                $request->input('billingAddress'),
            );

            return response()->json(['success' => true, 'data' => $cart->toArray()]);
        } catch (CheckoutException $exception) {
            return $exception->toResponse();
        } catch (Throwable $exception) {
            return $this->serverError('Error calculating tax', $exception);
        }
    }
}

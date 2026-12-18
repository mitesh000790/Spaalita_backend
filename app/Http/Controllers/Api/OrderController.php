<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CastException;
use App\Exceptions\CheckoutException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Resources\CreatedOrderResource;
use App\Http\Resources\OrderListResource;
use App\Http\Resources\OrderResource;
use App\Mail\OrderConfirmation;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Services\CheckoutService;
use App\Services\StripeService;
use App\Support\Js;
use App\Support\Like;
use App\Support\Pagination;
use App\Support\TypeCaster;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Stripe\StripeObject;
use Throwable;

class OrderController extends Controller
{
    private const ADDRESS_FIELDS = [
        'shippingAddress' => OrderAddress::TYPE_SHIPPING,
        'billingAddress' => OrderAddress::TYPE_BILLING,
    ];

    /**
     * GET /api/orders
     *
     * Admins see every order, guest checkouts included (user: null, see
     * guestInfo); other users only their own.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $pagination = Pagination::strict($request);
            $status = $request->query('status');
            $search = (string) $request->query('search', '');
            $authUser = $request->user();

            $query = Order::query();

            if (! $authUser->isAdmin()) {
                $query->where('user_id', $authUser->id);
            }

            if (Js::truthy($status)) {
                $query->where('status', $status);
            }

            if (trim($search) !== '') {
                $pattern = Like::contains($search);

                $query->where(fn (Builder $query) => $query
                    ->where('status', 'like', $pattern)
                    ->orWhere('guest_name', 'like', $pattern)
                    ->orWhere('guest_email', 'like', $pattern)
                    ->orWhereHas('user', fn (Builder $user) => $user
                        ->where('user_name', 'like', $pattern)
                        ->orWhere('email', 'like', $pattern))
                    ->orWhereHas('items.product', fn (Builder $product) => $product
                        ->where('product_name', 'like', $pattern)));
            }

            $total = $query->count();

            $orders = $pagination->apply($query->newestFirst())
                ->with(['user.billingAddress', 'user.shippingAddress', 'items', 'shippingAddress', 'billingAddress'])
                ->get();

            return response()->json([
                'success' => true,
                'data' => OrderListResource::collection($orders),
                'pagination' => [
                    'total' => $total,
                    'page' => $pagination->page,
                    'limit' => $pagination->limit,
                    'totalPages' => $pagination->pages($total),
                ],
            ]);
        } catch (Throwable $exception) {
            return $this->serverError('Error fetching orders', $exception);
        }
    }

    /**
     * POST /api/orders - checkout for guests and logged-in users.
     *
     * Returns the order and the Stripe client secret used to confirm payment
     * (by card, or with Klarna when paymentMethod is "klarna"). The amount is
     * priced from the catalogue; a cart the customer must correct gets a 4xx
     * response with a `code` (see CheckoutException).
     */
    public function store(StoreOrderRequest $request, CheckoutService $checkout): JsonResponse
    {
        try {
            [$order, $paymentIntent] = $checkout->placeOrder($request->validationData(), $request->user()?->id);

            $order->load(['user', 'items.product', 'shippingAddress', 'billingAddress']);

            return response()->json([
                'success' => true,
                'message' => 'Order created successfully',
                'data' => new CreatedOrderResource($order),
                'clientSecret' => $paymentIntent->client_secret,
            ], 201);
        } catch (CheckoutException $exception) {
            return $exception->toResponse();
        } catch (Throwable $exception) {
            return $this->serverError('Error creating order', $exception);
        }
    }

    /**
     * PUT /api/orders/{id}/status
     */
    public function updateStatus(Request $request, string $id): JsonResponse
    {
        try {
            $attributes = $request->exists('status')
                ? ['status' => TypeCaster::string($request->input('status'), 'status')]
                : [];

            $order = Order::query()->find($id);

            if ($order === null) {
                return response()->json(['success' => false, 'message' => 'Order not found'], 404);
            }

            $order->applyUpdate($attributes);

            return response()->json([
                'success' => true,
                'message' => 'Order status updated',
                'data' => new OrderResource($order->load(['items', 'shippingAddress', 'billingAddress'])),
            ]);
        } catch (Throwable $exception) {
            return $this->serverError('Error updating order', $exception);
        }
    }

    /**
     * PUT /api/orders/{id}
     *
     * Updatable: status, paymentStatus, billingAddress, shippingAddress
     * (an address sent replaces the stored one; null removes it).
     */
    public function update(Request $request, string $id): JsonResponse
    {
        try {
            $attributes = [];

            foreach (['status' => 'status', 'paymentStatus' => 'payment_status'] as $field => $column) {
                if ($request->exists($field)) {
                    $attributes[$column] = TypeCaster::string($request->input($field), $field);
                }
            }

            $addresses = [];

            foreach (self::ADDRESS_FIELDS as $field => $type) {
                if ($request->exists($field)) {
                    $addresses[$type] = $this->addressAttributes($request->input($field), $field);
                }
            }

            $order = Order::query()->find($id);

            if ($order === null) {
                return response()->json(['success' => false, 'message' => 'Order not found'], 404);
            }

            DB::transaction(function () use ($order, $attributes, $addresses) {
                foreach ($addresses as $type => $address) {
                    $order->addresses()->where('type', $type)->delete();

                    if ($address !== null) {
                        $order->addresses()->create(['type' => $type] + $address);
                    }
                }

                $order->applyUpdate($attributes);
            });

            return response()->json([
                'success' => true,
                'message' => 'Order updated',
                'data' => new OrderResource($order->load(['items', 'shippingAddress', 'billingAddress'])),
            ]);
        } catch (Throwable $exception) {
            return $this->serverError('Error updating order', $exception);
        }
    }

    /**
     * DELETE /api/orders/{id}
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $order = Order::query()->find($id);

            if ($order === null) {
                return response()->json(['success' => false, 'message' => 'Order not found'], 404);
            }

            $order->delete();

            return response()->json(['success' => true, 'message' => 'Order deleted successfully']);
        } catch (Throwable $exception) {
            return $this->serverError('Error deleting order', $exception);
        }
    }

    /**
     * POST /api/orders/webhook - Stripe events (verified with STRIPE_WEBHOOK_SECRET).
     *
     * payment_intent.succeeded marks the order paid; payment_intent.payment_failed marks it failed.
     * The same events cover card and Klarna payments (a Klarna payment that the customer
     * cancels, or that Klarna declines, sends payment_intent.payment_failed).
     *
     * Stripe can send an event more than once and in any order, so a paid order stays paid
     * (a failed attempt reported after the successful one does not change it) and its
     * coupon use is counted only once.
     */
    public function stripeWebhook(Request $request, StripeService $stripe): JsonResponse|Response
    {
        try {
            $event = $stripe->constructWebhookEvent($request->getContent(), $request->header('Stripe-Signature'));
        } catch (Throwable $exception) {
            Log::warning('Stripe webhook rejected: '.$exception->getMessage());

            return response('Webhook Error: '.$exception->getMessage(), 400);
        }

        $paymentIntent = $event->data->object;

        Log::info("Stripe webhook received: {$event->type} {$paymentIntent->id}");

        match ($event->type) {
            'payment_intent.succeeded' => $this->markPaid($paymentIntent),
            'payment_intent.payment_failed' => $this->markFailed($paymentIntent),
            default => null,
        };

        return response()->json(['received' => true]);
    }

    /**
     * Mark the PaymentIntent's order paid (once) and count the use of its coupon.
     */
    private function markPaid(StripeObject $paymentIntent): void
    {
        $orderId = DB::transaction(function () use ($paymentIntent) {
            $order = Order::query()->where('payment_intent_id', $paymentIntent->id)->lockForUpdate()->first();

            if ($order === null) {
                Log::warning("Stripe webhook: no order found for {$paymentIntent->id}, no email sent.");

                return null;
            }

            if ($order->payment_status === 'succeeded') {
                Log::info("Stripe webhook: order {$order->id} is already paid, no email sent again.");

                return null;
            }

            $order->applyUpdate(['payment_status' => 'succeeded', 'status' => 'paid']);

            // Coupon usage limits count paid orders (applying a coupon in the cart is only a preview)
            if ($order->coupon_code !== null) {
                Coupon::query()->where('code', $order->coupon_code)->increment('usage_count');
            }

            $received = $paymentIntent['amount_received'] ?? null;
            $expected = (int) round($order->total_amount * 100);

            if (is_int($received) && $received !== $expected) {
                Log::warning("Order {$order->id}: Stripe received {$received} cents, the order total is {$expected} cents.");
            }

            return $order->id;
        });

        if ($orderId === null) {
            return;
        }

        $order = Order::query()
            ->with(['user', 'items', 'billingAddress'])
            ->find($orderId);

        if ($order === null) {
            Log::error("Paid order {$orderId} could not be reloaded for confirmation emails.");

            return;
        }

        $this->sendOrderConfirmationEmails($order);
    }

    private function sendOrderConfirmationEmails(Order $order): void
    {
        $recipients = [
            'customer' => $order->user?->email ?? $order->guest_email ?? $order->billingAddress?->email,
            'seller' => config('mail.order_notification_address'),
        ];

        foreach ($recipients as $audience => $email) {
            if (! is_string($email) || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false) {
                Log::warning("Order {$order->id}: {$audience} confirmation email was not sent because no valid recipient is configured.");

                continue;
            }

            try {
                Mail::to(trim($email))->send(new OrderConfirmation(
                    $order,
                    $audience === 'seller',
                    strtoupper((string) config('services.stripe.currency', 'cad')),
                ));

                Log::info("Order {$order->id}: {$audience} confirmation email sent.");
            } catch (Throwable $exception) {
                Log::error("Order {$order->id}: {$audience} confirmation email failed: ".$exception->getMessage());
            }
        }
    }

    /**
     * Mark the PaymentIntent's order failed, unless it has already been paid.
     */
    private function markFailed(StripeObject $paymentIntent): void
    {
        $order = Order::query()->where('payment_intent_id', $paymentIntent->id)->first();

        if ($order !== null && $order->payment_status !== 'succeeded') {
            $order->applyUpdate(['payment_status' => 'failed', 'status' => 'failed']);
        }
    }

    /**
     * @return array<string, string>|null
     */
    private function addressAttributes(mixed $address, string $field): ?array
    {
        if ($address === null) {
            return null;
        }

        if (! is_array($address) || ($address !== [] && array_is_list($address))) {
            throw CastException::make('Embedded', $address, $field);
        }

        $attributes = [];

        foreach (OrderAddress::FIELDS as $key => $column) {
            $attributes[$column] = TypeCaster::string($address[$key] ?? null, "{$field}.{$key}") ?? '';
        }

        return $attributes;
    }
}

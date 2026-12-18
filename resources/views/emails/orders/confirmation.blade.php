@php
    $money = fn ($amount) => $currency.' '.number_format((float) $amount, 2);
    $subtotal = $order->items->sum(fn ($item) => (float) $item->price * $item->qty);
    $discount = (float) $order->coupon_discount_amount;
    $customerEmail = $order->user?->email ?? $order->guest_email ?? $order->billingAddress?->email;
    $customerName = $order->guest_name ?? $order->billingAddress?->name
        ?? trim($order->billingAddress?->first_name.' '.$order->billingAddress?->last_name);
    $shipping = $order->shippingAddress;
    $shippingLines = $shipping === null ? [] : array_filter([
        $shipping->name ?: trim($shipping->first_name.' '.$shipping->last_name),
        $shipping->address,
        implode(', ', array_filter([$shipping->city, $shipping->state, $shipping->zip])),
        $shipping->country,
    ]);

    $head = 'padding:10px 12px;background:#f4f1ee;border:1px solid #e2ddd8;font-size:13px;';
    $cell = 'padding:10px 12px;border:1px solid #e2ddd8;font-size:14px;vertical-align:top;';
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="margin:0;padding:0;background:#f7f7f7;font-family:Arial,Helvetica,sans-serif;color:#333333;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7f7f7;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border:1px solid #e2ddd8;">
                    <tr>
                        <td style="padding:24px;background:#2f2a27;color:#ffffff;text-align:center;">
                            <div style="font-size:14px;letter-spacing:2px;">SPA A'LITA</div>
                            <h1 style="margin:10px 0 0;font-size:22px;">{{ $sellerCopy ? 'New paid order' : 'Thank you for your order' }}</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;">
                            <p style="margin:0 0 6px;font-size:14px;"><strong>Order number:</strong> #{{ $order->id }}</p>

                            @if ($sellerCopy)
                                <p style="margin:0 0 6px;font-size:14px;"><strong>Customer:</strong> {{ $customerName ?: 'Not provided' }}</p>
                                <p style="margin:0 0 6px;font-size:14px;"><strong>Email:</strong> {{ $customerEmail ?? 'Not provided' }}</p>
                            @elseif ($customerName)
                                <p style="margin:12px 0 0;font-size:14px;">Hi {{ $customerName }}, we have received your payment. Your order details are below.</p>
                            @endif

                            <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px;border-collapse:collapse;">
                                <thead>
                                    <tr>
                                        <th scope="col" align="left" style="{{ $head }}">Item</th>
                                        <th scope="col" align="center" style="{{ $head }}">Qty</th>
                                        <th scope="col" align="right" style="{{ $head }}">Price</th>
                                        <th scope="col" align="right" style="{{ $head }}">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($order->items as $item)
                                        <tr>
                                            <td style="{{ $cell }}">{{ $item->name }}</td>
                                            <td align="center" style="{{ $cell }}">{{ $item->qty }}</td>
                                            <td align="right" style="{{ $cell }}white-space:nowrap;">{{ $money($item->price) }}</td>
                                            <td align="right" style="{{ $cell }}white-space:nowrap;">{{ $money((float) $item->price * $item->qty) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    @if ($discount > 0)
                                        <tr>
                                            <td colspan="3" align="right" style="{{ $cell }}">Subtotal</td>
                                            <td align="right" style="{{ $cell }}white-space:nowrap;">{{ $money($subtotal) }}</td>
                                        </tr>
                                        <tr>
                                            <td colspan="3" align="right" style="{{ $cell }}">Discount{{ $order->coupon_code ? ' ('.$order->coupon_code.')' : '' }}</td>
                                            <td align="right" style="{{ $cell }}white-space:nowrap;">- {{ $money($discount) }}</td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <td colspan="3" align="right" style="{{ $head }}font-size:15px;"><strong>Total paid</strong></td>
                                        <td align="right" style="{{ $head }}font-size:15px;white-space:nowrap;"><strong>{{ $money($order->total_amount) }}</strong></td>
                                    </tr>
                                </tfoot>
                            </table>

                            @if ($shippingLines !== [])
                                <p style="margin:20px 0 6px;font-size:14px;"><strong>Shipping address</strong></p>
                                <p style="margin:0;font-size:14px;line-height:1.6;">
                                    @foreach ($shippingLines as $line)
                                        {{ $line }}<br>
                                    @endforeach
                                </p>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

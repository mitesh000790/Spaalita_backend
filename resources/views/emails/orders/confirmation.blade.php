@php
    $money = fn ($amount) => ($amount < 0 ? '-' : '').'$'.number_format(abs((float) $amount), 2);
    $subtotal = $order->items->sum(fn ($item) => (float) $item->price * $item->qty);
    $discount = (float) $order->coupon_discount_amount;
    $shippingAmount = (float) $order->shipping_amount;
    $shippingDue = $shippingAmount - (float) $order->coupon_free_shipping_amount;
    $customerEmail = $order->user?->email ?? $order->guest_email ?? $order->billingAddress?->email;
    $customerName = $order->guest_name
        ?: ($order->billingAddress?->name
        ?: trim($order->billingAddress?->first_name.' '.$order->billingAddress?->last_name));
    $firstName = $order->billingAddress?->first_name ?: strtok((string) $customerName, ' ');
    $paymentLabel = $order->payment_method === 'klarna' ? 'Klarna' : 'Online payment';

    // Email clients need absolute image addresses; anything else is left out.
    $imageUrl = function (?string $image) {
        if (! $image || str_starts_with($image, 'data:')) {
            return null;
        }

        $url = preg_match('#^https?://#i', $image) ? $image : rtrim((string) config('app.url'), '/').'/'.ltrim($image, '/');

        return str_replace(' ', '%20', $url);
    };

    $shipping = $order->shippingAddress;
    $shippingLines = $shipping === null ? [] : array_filter([
        $shipping->name ?: trim($shipping->first_name.' '.$shipping->last_name),
        $shipping->address,
        implode(', ', array_filter([$shipping->city, $shipping->state, $shipping->zip])),
        $shipping->country,
    ]);

    $purple = '#7f54b3';
    $line = 'border-bottom:1px solid #e0e0e0;';
    $total = 'padding:8px 0;font-size:14px;color:#555555;';
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="margin:0;padding:0;background:#ffffff;font-family:Arial,Helvetica,sans-serif;color:#3c3c3c;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center" style="padding:24px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;text-align:left;">
                    <tr>
                        <td>
                            <p style="margin:0 0 20px;font-size:20px;color:{{ $purple }};">Spa A&rsquo;lita</p>
                            <h1 style="margin:0 0 18px;font-size:28px;line-height:1.3;color:#1e1e1e;">
                                {{ $sellerCopy ? 'New order: #'.$order->id : 'Thank you for your order' }}
                            </h1>
                            <div style="margin:0 0 32px;font-size:15px;line-height:1.6;color:#555555;">
                                @if ($sellerCopy)
                                    <p style="margin:0;">You&rsquo;ve received a new order from {{ $customerName ?: ($customerEmail ?? 'a customer') }}:</p>
                                    @if ($customerName && $customerEmail)
                                        <p style="margin:0;">{{ $customerEmail }}</p>
                                    @endif
                                @else
                                    <p style="margin:0 0 16px;">Hi {{ $firstName ?: 'there' }},</p>
                                    <p style="margin:0 0 16px;">Just to let you know &mdash; we&rsquo;ve received your order, and it is now being processed.</p>
                                    <p style="margin:0;">Here&rsquo;s a reminder of what you&rsquo;ve ordered:</p>
                                @endif
                            </div>

                            <h2 style="margin:0 0 6px;font-size:18px;color:#1e1e1e;">Order summary</h2>
                            <p style="margin:0 0 20px;font-size:14px;">
                                <span style="color:{{ $sellerCopy ? $purple : '#1e1e1e' }};">Order #{{ $order->id }}</span>
                                @if ($order->created_at)
                                    ({{ $order->created_at->format('F j, Y') }})
                                @endif
                            </p>

                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
                                <thead>
                                    <tr>
                                        <th scope="col" colspan="2" align="left" style="padding:8px 0;font-size:13px;">Product</th>
                                        <th scope="col" align="right" style="padding:8px 8px;font-size:13px;">Quantity</th>
                                        <th scope="col" align="right" style="padding:8px 0;font-size:13px;">Price</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($order->items as $item)
                                        <tr>
                                            <td width="64" style="padding:10px 0;">
                                                @if ($src = $imageUrl($item->image))
                                                    <img src="{{ $src }}" alt="" width="48" height="48" style="display:block;border:0;object-fit:cover;">
                                                @endif
                                            </td>
                                            <td style="padding:10px 8px 10px 0;font-size:14px;line-height:1.5;">{{ $item->name }}</td>
                                            <td align="right" style="padding:10px 8px;font-size:14px;">&times;{{ $item->qty }}</td>
                                            <td align="right" style="padding:10px 0;font-size:14px;white-space:nowrap;">{{ $money((float) $item->price * $item->qty) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>

                            <div style="{{ $line }}height:20px;"></div>
                            <div style="{{ $line }}height:20px;margin-bottom:20px;"></div>

                            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
                                <tr>
                                    <td style="{{ $total }}">Subtotal:</td>
                                    <td align="right" style="{{ $total }}">{{ $money($subtotal) }}</td>
                                </tr>
                                @if ($discount > 0)
                                    <tr>
                                        <td style="{{ $total }}">Discount{{ $order->coupon_code ? ' ('.$order->coupon_code.')' : '' }}:</td>
                                        <td align="right" style="{{ $total }}">{{ $money(-$discount) }}</td>
                                    </tr>
                                @endif
                                @if ($shippingAmount > 0)
                                    <tr>
                                        <td style="{{ $total }}">Shipping:</td>
                                        <td align="right" style="{{ $total }}">{{ $shippingDue > 0 ? $money($shippingDue) : 'Free' }}</td>
                                    </tr>
                                @endif
                                @if ((float) $order->tax_amount > 0)
                                    <tr>
                                        <td style="{{ $total }}">Tax ({{ (float) $order->tax_rate }}%):</td>
                                        <td align="right" style="{{ $total }}">{{ $money($order->tax_amount) }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td style="{{ $total }}font-weight:bold;color:#1e1e1e;">Total:</td>
                                    <td align="right" style="{{ $total }}font-size:18px;font-weight:bold;color:#1e1e1e;">{{ $money($order->total_amount) }} {{ $currency }}</td>
                                </tr>
                                <tr>
                                    <td style="{{ $total }}">Payment method:</td>
                                    <td align="right" style="{{ $total }}">{{ $paymentLabel }}</td>
                                </tr>
                            </table>

                            @if ($shippingLines !== [])
                                <h2 style="margin:28px 0 8px;font-size:16px;color:#1e1e1e;">Shipping address</h2>
                                <p style="margin:0;font-size:14px;line-height:1.6;color:#555555;">
                                    @foreach ($shippingLines as $addressLine)
                                        {{ $addressLine }}<br>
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

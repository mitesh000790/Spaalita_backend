<!doctype html>
<html lang="en">
<body>
    <h1>{{ $sellerCopy ? 'New paid order' : 'Thank you for your order' }}</h1>
    <p>Order #{{ $order->id }}</p>

    @if ($sellerCopy)
        <p>
            Customer:
            {{ $order->user?->email ?? $order->guest_email ?? $order->billingAddress?->email ?? 'Not provided' }}
        </p>
    @endif

    <table>
        <thead>
            <tr>
                <th scope="col">Item</th>
                <th scope="col">Quantity</th>
                <th scope="col">Price</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->qty }}</td>
                    <td>{{ $currency }} {{ number_format((float) $item->price, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p>
        <strong>Total paid:</strong>
        {{ $currency }} {{ number_format((float) $order->total_amount, 2) }}
    </p>
</body>
</html>

<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public bool $sellerCopy,
        public string $currency,
    ) {
        $this->order->loadMissing(['user', 'items', 'billingAddress', 'shippingAddress']);
    }

    public function envelope(): Envelope
    {
        $subject = $this->sellerCopy
            ? "New paid order #{$this->order->id}"
            : "Order confirmation #{$this->order->id}";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.orders.confirmation');
    }
}

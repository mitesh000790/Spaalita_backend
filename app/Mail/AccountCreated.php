<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Welcomes a customer whose account was created at checkout, with a link to
 * set their password. It goes to the account's own email only.
 */
class AccountCreated extends Mailable
{
    public function __construct(
        public string $firstName,
        public string $setPasswordLink,
        public int $hours,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your account is ready: set your password');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.users.account-created');
    }
}

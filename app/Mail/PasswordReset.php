<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The only place a password reset link is delivered: to the account's own email.
 */
class PasswordReset extends Mailable
{
    public function __construct(
        public string $firstName,
        public string $resetLink,
        public int $minutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Reset your password');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.users.password-reset');
    }
}

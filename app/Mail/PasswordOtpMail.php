<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PasswordOtpMail extends Mailable
{
    public function __construct(
        public User $user,
        public string $otp,
        public int $minutes,
        public string $company,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->otp.' is your '.$this->company.' password reset code');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.password-otp', with: [
            'user' => $this->user,
            'otp' => $this->otp,
            'minutes' => $this->minutes,
            'company' => $this->company,
        ]);
    }
}

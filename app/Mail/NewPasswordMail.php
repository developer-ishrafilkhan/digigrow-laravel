<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NewPasswordMail extends Mailable
{
    public function __construct(
        public User $user,
        public string $password,
        public string $company,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your new ' . $this->company . ' password');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.new-password', with: [
            'user' => $this->user,
            'password' => $this->password,
            'loginUrl' => route('login'),
            'company' => $this->company,
        ]);
    }
}

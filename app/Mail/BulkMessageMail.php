<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BulkMessageMail extends Mailable
{
    public function __construct(
        public string $heading,
        public string $plainBody,
        public string $company,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->heading);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.message', with: [
            'heading' => $this->heading,
            'bodyHtml' => nl2br(e($this->plainBody)),
            'company' => $this->company,
        ]);
    }
}

<?php

namespace App\Mail;

use App\Models\DemoRegistrationRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DemoRegistrationRequested extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public DemoRegistrationRequest $registration,
        public string $reviewUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nouvelle demande d’accès à la démo',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.demo-registration-requested',
        );
    }
}

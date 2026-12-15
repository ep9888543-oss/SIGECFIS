<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProjectAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $projectName,
        public string $alertMessage,
        public string $severity,
        public string $alertType,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'SIGECFIS · Alerta ' . strtoupper($this->severity) . ' en ' . $this->projectName,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.project-alert');
    }
}

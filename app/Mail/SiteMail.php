<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * One Markdown mailable for all site emails (order and enquiry notifications).
 * The view is resources/views/mail/{template}.blade.php.
 */
class SiteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $template,
        public string $subjectLine,
        public array $data = [],
        public ?string $replyToAddress = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $this->subjectLine)),
            replyTo: $this->replyToAddress ? [new Address($this->replyToAddress)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: "mail.{$this->template}", with: $this->data);
    }
}

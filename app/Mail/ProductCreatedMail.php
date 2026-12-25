<?php

declare(strict_types=1);

namespace App\Mail;

use App\DTOs\Product\ProductNotificationData;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ProductCreatedMail extends Mailable
{
    public function __construct(public readonly ProductNotificationData $product)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Product created: {$this->product->name}");
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.products.notification',
            text: 'emails.products.notification-text',
            with: ['heading' => 'A product has been created'],
        );
    }
}

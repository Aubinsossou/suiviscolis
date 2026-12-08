<?php

namespace App\Mail;

use App\Models\ShippingRequest;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AdminShippingRequested extends Mailable
{
    public function __construct(public ShippingRequest $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Neue Versandanfrage – '.$this->order->reference);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin-shipping-requested');
    }
}

<?php

namespace App\Mail;

use App\Models\Shipment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AdminRouteStarted extends Mailable
{
    public function __construct(public Shipment $shipment) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Sendung gestartet – '.$this->shipment->tracking_number);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin-route-started');
    }
}

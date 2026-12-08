<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AdminCustomerRegistered extends Mailable
{
    public function __construct(public User $customer) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Neues Kundenkonto bei ArkonaGo');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin-customer-registered');
    }
}

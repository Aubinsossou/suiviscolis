<?php
namespace App\Mail;
use App\Models\Shipment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
class ShipmentStatusUpdated extends Mailable {
 public function __construct(public Shipment $shipment, public string $status) {}
 public function envelope(): Envelope { return new Envelope(subject:'Mise à jour de votre colis ArkonaGo'); }
 public function content(): Content { return new Content(view:'emails.status-updated',with:['trackingUrl'=>rtrim(config('seo.site_url'),'/').'/?tracking='.rawurlencode($this->shipment->tracking_number).'#carte']); }
}

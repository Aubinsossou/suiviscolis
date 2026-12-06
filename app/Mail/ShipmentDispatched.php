<?php
namespace App\Mail;
use App\Models\Shipment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
class ShipmentDispatched extends Mailable {
 use Queueable, SerializesModels;
 public function __construct(public Shipment $shipment) {}
 public function envelope(): Envelope { return new Envelope(subject: 'Votre colis ArkonaGo : confirmation et suivi'); }
 public function content(): Content { return new Content(view:'emails.shipment-dispatched', with:['trackingUrl'=>rtrim(config('seo.site_url'),'/').'/?tracking='.rawurlencode($this->shipment->tracking_number).'#carte']); }
 public function attachments(): array {
  $name=preg_replace('/[^A-Za-z0-9_-]/','', $this->shipment->tracking_number);
  return [Attachment::fromData(fn()=>Pdf::loadView('emails.shipment-receipt',['shipment'=>$this->shipment])->setPaper('a4')->output(), 'justificatif-'.($name ?: 'colis').'.pdf')->withMime('application/pdf')];
 }
}

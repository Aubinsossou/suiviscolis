<?php
namespace App\Mail;
use App\Models\Shipment;
use App\Models\DeliveryProof;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
class DeliveryConfirmed extends Mailable {
 public function __construct(public Shipment $shipment, public DeliveryProof $proof) {}
 public function envelope(): Envelope { return new Envelope(subject:'Zustellung bestätigt — '.$this->shipment->tracking_number); }
 public function content(): Content { return new Content(view:'emails.delivery-confirmed'); }
 public function attachments(): array { $name=preg_replace('/[^A-Za-z0-9_-]/','',$this->shipment->tracking_number); return [Attachment::fromData(fn()=>Pdf::loadView('emails.delivery-proof-pdf',['shipment'=>$this->shipment,'proof'=>$this->proof])->setPaper('a4')->output(),'zustellnachweis-'.($name ?: 'colis').'.pdf')->withMime('application/pdf')]; }
}

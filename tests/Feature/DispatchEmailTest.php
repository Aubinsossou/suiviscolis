<?php
namespace Tests\Feature;
use App\Mail\ShipmentDispatched;
use App\Models\Shipment;
use Barryvdh\DomPDF\Facade\Pdf;
use Tests\TestCase;
class DispatchEmailTest extends TestCase {
 public function test_message_and_receipt_contain_shipment_details(): void {
  $shipment=new Shipment(['tracking_number'=>'TEST-123','parcel_name'=>'Jeu','origin'=>'Malchow','destination'=>'Berlin','carrier'=>'ArkonaGo','status'=>'En cours de livraison']);
  $mail=new ShipmentDispatched($shipment);
  $html=$mail->render();$this->assertStringContainsString('TEST-123',$html);$this->assertStringContainsString('Berlin',$html);
  $this->assertCount(1,$mail->attachments());
  $pdf=Pdf::loadView('emails.shipment-receipt',['shipment'=>$shipment])->setPaper('a4')->output();$this->assertStringStartsWith('%PDF-',$pdf);$this->assertStringContainsString('/Subtype /Image',$pdf);
 }
}

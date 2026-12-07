<?php
namespace Tests\Feature;
use App\Mail\DeliveryConfirmed;
use App\Models\Shipment;
use App\Models\User;
use App\Services\DeliveryProofSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
class DeliveryProofEmailTest extends TestCase {
 use RefreshDatabase;
 public function test_delivery_sends_separate_proofs_and_does_not_duplicate(): void {
  Mail::fake();config(['mail.default'=>'smtp','mail.delivery_admin_address'=>'admin@example.test']);
  $driver=User::factory()->create(['role'=>'driver','is_admin'=>false,'is_active'=>true]);
  $shipment=Shipment::create(['tracking_number'=>'KS-DELIVERY-TEST','parcel_name'=>'Jouet','origin'=>'Malchow','destination'=>'Berlin','carrier'=>'ArkonaGo','status'=>'En cours de livraison','driver_id'=>$driver->id,'recipient_email'=>'client@example.test','delivery_code_hash'=>Hash::make('123456'),'delivery_min_days'=>1,'delivery_max_days'=>3]);
  $this->actingAs($driver)->post(route('driver.deliver',$shipment),['recipient_name'=>'Client','confirmation_code'=>'123456'])->assertRedirect()->assertSessionHasNoErrors();
  Mail::assertSent(DeliveryConfirmed::class,2);Mail::assertSent(DeliveryConfirmed::class,fn($mail)=>$mail->hasTo('client@example.test'));Mail::assertSent(DeliveryConfirmed::class,fn($mail)=>$mail->hasTo('admin@example.test'));
  $this->assertDatabaseHas('delivery_proof_notifications',['shipment_id'=>$shipment->id,'audience'=>'client','status'=>'accepted']);$this->assertDatabaseHas('delivery_proof_notifications',['shipment_id'=>$shipment->id,'audience'=>'admin','status'=>'accepted']);
  app(DeliveryProofSender::class)->send($shipment->fresh());Mail::assertSent(DeliveryConfirmed::class,2);
  $proof=$shipment->fresh()->deliveryProof;$mail=new DeliveryConfirmed($shipment,$proof);$this->assertStringContainsString('KS-DELIVERY-TEST',$mail->render());$this->assertCount(1,$mail->attachments());
  $pdf=\Barryvdh\DomPDF\Facade\Pdf::loadView('emails.delivery-proof-pdf',compact('shipment','proof'))->output();$this->assertStringStartsWith('%PDF-',$pdf);$this->assertStringContainsString('/Subtype /Image',$pdf);
 }
 public function test_unconfigured_mail_does_not_undo_delivery(): void {
  config(['mail.default'=>'log','mail.delivery_admin_address'=>'admin@example.test']);$driver=User::factory()->create(['role'=>'driver','is_admin'=>false,'is_active'=>true]);
  $s=Shipment::create(['tracking_number'=>'KS-UNCONFIGURED','parcel_name'=>'Jouet','origin'=>'Malchow','destination'=>'Berlin','carrier'=>'ArkonaGo','status'=>'En cours de livraison','driver_id'=>$driver->id,'recipient_email'=>'client@example.test','delivery_code_hash'=>Hash::make('123456'),'delivery_min_days'=>1,'delivery_max_days'=>3]);
  $this->actingAs($driver)->post(route('driver.deliver',$s),['recipient_name'=>'Client','confirmation_code'=>'123456'])->assertRedirect();$this->assertSame('Livré',$s->fresh()->status);$this->assertDatabaseHas('delivery_proof_notifications',['shipment_id'=>$s->id,'audience'=>'client','status'=>'unconfigured']);
 }
}

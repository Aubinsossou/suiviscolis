<?php
namespace App\Services;
use App\Mail\DeliveryConfirmed;
use App\Models\DeliveryProofNotification;
use App\Models\Shipment;
use Illuminate\Support\Facades\Mail;
use Throwable;
class DeliveryProofSender {
 public function send(Shipment $shipment): void {
  $proof=$shipment->deliveryProof; if(!$proof) return;
  foreach(['client'=>$shipment->recipient_email,'admin'=>config('mail.delivery_admin_address')] as $audience=>$address) {
   $log=DeliveryProofNotification::firstOrCreate(['shipment_id'=>$shipment->id,'audience'=>$audience],['recipient'=>$address,'status'=>'pending']);
   if(!$log->wasRecentlyCreated) continue;
   if(!$address || !filter_var($address,FILTER_VALIDATE_EMAIL)) {$log->update(['status'=>'missing_address']);continue;}
   if(in_array(config('mail.default'),['log','array'],true)) {$log->update(['status'=>'unconfigured']);continue;}
   $log->update(['status'=>'sending']);
   try {Mail::to($address)->send(new DeliveryConfirmed($shipment,$proof));$log->update(['status'=>'accepted']);}
   catch(Throwable $e){$log->update(['status'=>'unknown']);report($e);}
  }
 }
}

<?php
namespace App\Services;
use App\Mail\ShipmentStatusUpdated;
use App\Models\Shipment;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Mail;
use Throwable;
class StatusNotificationSender {
 public function send(Shipment $shipment,string $status): void {
  if (!$shipment->status_notifications || !$shipment->recipient_email) return;
  $log=NotificationLog::create(['shipment_id'=>$shipment->id,'event'=>$status,'status'=>'pending']);
  if(in_array(config('mail.default'),['log','array'],true)){ $log->update(['status'=>'unconfigured']); return; }
  try { Mail::to($shipment->recipient_email)->send(new ShipmentStatusUpdated($shipment,$status));$log->update(['status'=>'accepted']); }
  catch(Throwable $e){$log->update(['status'=>'unknown']);report($e);}
 }
}

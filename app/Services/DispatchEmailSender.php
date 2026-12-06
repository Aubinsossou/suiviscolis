<?php
namespace App\Services;
use App\Mail\ShipmentDispatched;
use App\Models\Shipment;
use Illuminate\Support\Facades\Mail;
use Throwable;
class DispatchEmailSender {
 public function send(Shipment $shipment, bool $retryUnknown = false): string {
  if (!$shipment->recipient_email) return 'missing_email';
  if (in_array(config('mail.default'), ['log','array'], true)) return 'unconfigured';
  $claimed=Shipment::whereKey($shipment->id)->whereIn('dispatch_email_status', $retryUnknown ? ['not_sent','failed','unknown'] : ['not_sent','failed'])->whereNotNull('simulation_started_at')->update(['dispatch_email_status'=>'sending']);
  if (!$claimed) return 'already_processed';
  try {
   Mail::to($shipment->recipient_email)->send(new ShipmentDispatched($shipment->fresh()));
   $shipment->update(['dispatch_email_status'=>'accepted','dispatch_email_accepted_at'=>now()]);
   return 'accepted';
  } catch (Throwable $e) {
   $shipment->update(['dispatch_email_status'=>'unknown']);
   report($e);
   return 'unknown';
  }
 }
}

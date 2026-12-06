<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ShippingRequest extends Model {
 protected $fillable=['reference','user_id','sender_name','sender_email','sender_phone','sender_address','sender_postal_code','sender_city','sender_country','recipient_name','recipient_email','recipient_phone','recipient_address','recipient_postal_code','recipient_city','recipient_country','contents','weight_kg','length_cm','width_cm','height_cm','notes','status','shipment_id','rate_id','price_cents','tax_type','rate_name','quote_token','paid_at','paid_recorded_by'];
 protected function casts(): array { return ['paid_at'=>'datetime']; }
 public function shipment(): BelongsTo{return $this->belongsTo(Shipment::class);}
}

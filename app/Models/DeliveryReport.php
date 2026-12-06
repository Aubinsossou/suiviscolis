<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class DeliveryReport extends Model {
 protected $fillable=['shipment_id','email','message','status'];
 public function shipment(): BelongsTo { return $this->belongsTo(Shipment::class); }
}

<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class DeliveryRequest extends Model { protected $fillable=['shipment_id','type','requested_date','message','status']; protected function casts(): array{return ['requested_date'=>'date'];} public function shipment(): BelongsTo{return $this->belongsTo(Shipment::class);} }

<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DeliveryProof extends Model { protected $fillable=['shipment_id','driver_id','recipient_name','delivered_at','note','verification_method']; protected function casts(): array { return ['delivered_at'=>'datetime']; } }

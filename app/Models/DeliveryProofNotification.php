<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DeliveryProofNotification extends Model { protected $fillable=['shipment_id','audience','recipient','status']; }

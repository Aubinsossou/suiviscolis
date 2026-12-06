<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class NotificationLog extends Model { protected $fillable=['shipment_id','event','status']; }

<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ShippingRate extends Model { protected $fillable=['name','origin_country','destination_country','min_weight_kg','max_weight_kg','max_length_cm','max_width_cm','max_height_cm','price_cents','tax_type','active']; protected function casts(): array{return ['active'=>'boolean','price_cents'=>'integer'];} }

<?php
namespace App\Services;
use App\Models\ShippingRate;
class ShippingRateCalculator {
 public function find(array $data, bool $lock = false): ?ShippingRate {
  $query=ShippingRate::where('active',true)->where('origin_country',strtoupper(trim($data['sender_country'])))->where('destination_country',strtoupper(trim($data['recipient_country'])))
   ->where('min_weight_kg','<=',$data['weight_kg'])->where('max_weight_kg','>=',$data['weight_kg'])
   ->where('max_length_cm','>=',$data['length_cm'])->where('max_width_cm','>=',$data['width_cm'])->where('max_height_cm','>=',$data['height_cm'])
   ->orderBy('price_cents')->orderBy('id');
  if($lock) $query->lockForUpdate();
  return $query->first();
 }
}

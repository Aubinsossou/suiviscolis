<?php
namespace Database\Seeders;
use App\Models\ShippingRate;
use Illuminate\Database\Seeder;
class ShippingRateSeeder extends Seeder {
 public function run(): void {
  ShippingRate::firstOrCreate(['name'=>'Petit colis Allemagne','origin_country'=>'DE','destination_country'=>'DE'],['min_weight_kg'=>0.01,'max_weight_kg'=>5,'max_length_cm'=>60,'max_width_cm'=>40,'max_height_cm'=>40,'price_cents'=>699,'tax_type'=>'TTC','active'=>true]);
  ShippingRate::firstOrCreate(['name'=>'Grand colis Allemagne','origin_country'=>'DE','destination_country'=>'DE'],['min_weight_kg'=>0.01,'max_weight_kg'=>20,'max_length_cm'=>100,'max_width_cm'=>60,'max_height_cm'=>60,'price_cents'=>1099,'tax_type'=>'TTC','active'=>true]);
 }
}

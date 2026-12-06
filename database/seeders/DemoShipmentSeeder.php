<?php
namespace Database\Seeders;
use App\Models\Shipment;
use Illuminate\Database\Seeder;
class DemoShipmentSeeder extends Seeder {
 public function run(): void {
  foreach ([
   ['KS-2026-001','CAT UTV 2-Sitzer Elektroauto für Kinder mit 10,8V Lithium-Akku','ArkonaGo','Porto-Novo',6.4969,2.6289],
   ['DHL-1234567890','Marvel Spidey und seine Super-Freunde Elektroauto für Kinder mit 10,8V Akku und Fernbedienung','ArkonaGo','Paris',48.8566,2.3522],
  ] as [$number,$name,$carrier,$destination,$lat,$lng]) {
   $shipment=Shipment::firstOrCreate(['tracking_number'=>$number],['parcel_name'=>$name,'carrier'=>$carrier,'origin'=>'Lindenallee 26, 17213 Malchow, Allemagne','destination'=>$destination,'status'=>'En préparation','destination_latitude'=>$lat,'destination_longitude'=>$lng,'simulated'=>true]);
   if($shipment->wasRecentlyCreated) $shipment->events()->create(['status'=>'En préparation','description'=>'Colis enregistré, itinéraire à calculer.','occurred_at'=>now()]);
  }
 }
}

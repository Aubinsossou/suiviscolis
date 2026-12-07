<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
class RoutePreview {
 public function calculate(string $destination, ?float $lat, ?float $lng): array {
  $key=config('services.geoapify.key'); if(!$key) throw ValidationException::withMessages(['route'=>'Configurez la clé Geoapify avant de calculer l’itinéraire.']);
  try {
   $origin=Http::timeout(10)->get('https://api.geoapify.com/v1/geocode/search',['text'=>'Lindenallee 26, 17213 Malchow, Allemagne','format'=>'json','limit'=>1,'apiKey'=>$key]);$start=$origin->json('results.0');
   if(!$origin->successful() || !isset($start['lat'],$start['lon'])) throw ValidationException::withMessages(['route'=>'Adresse de départ introuvable.']);
   if($lat===null || $lng===null) { $response=Http::timeout(10)->get('https://api.geoapify.com/v1/geocode/search',['text'=>$destination,'format'=>'json','limit'=>1,'apiKey'=>$key]);$end=$response->json('results.0');if(!$response->successful() || !isset($end['lat'],$end['lon'])) throw ValidationException::withMessages(['route'=>'Adresse de destination introuvable. Sélectionnez-la sur la carte.']);$lat=(float)$end['lat'];$lng=(float)$end['lon']; }
   $route=Http::timeout(15)->get('https://api.geoapify.com/v1/routing',['waypoints'=>$start['lat'].','.$start['lon'].'|'.$lat.','.$lng,'mode'=>'drive','apiKey'=>$key]);$feature=$route->json('features.0');$lines=data_get($feature,'geometry.coordinates');$seconds=data_get($feature,'properties.time');
   if(!$route->successful() || data_get($feature,'geometry.type')!=='MultiLineString' || !is_array($lines) || !is_numeric($seconds) || $seconds<=0) throw ValidationException::withMessages(['route'=>'Le calcul de l’itinéraire a échoué.']);
   $points=[];foreach($lines as $line) foreach($line as $point) if(is_array($point) && count($point)>=2 && is_numeric($point[0]) && is_numeric($point[1]) && abs((float)$point[0])<=180 && abs((float)$point[1])<=90) $points[]=[(float)$point[1],(float)$point[0]];
   if(count($points)<2 || count($points)>20000) throw ValidationException::withMessages(['route'=>'Le trajet retourné est incomplet ou trop volumineux.']);
   return ['points'=>$points,'seconds'=>(int)ceil($seconds),'latitude'=>$lat,'longitude'=>$lng];
  } catch (\Illuminate\Http\Client\ConnectionException $e) { throw ValidationException::withMessages(['route'=>'Le service de calcul est indisponible.']); }
 }
}

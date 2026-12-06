<?php
namespace App\Services;
use Illuminate\Validation\ValidationException;
class DeliveryStatus {
 private const NEXT=[
  'En préparation'=>['Pris en charge'], 'Colis pris en charge'=>['En transit','En cours de livraison'], 'Pris en charge'=>['En transit','En cours de livraison'],
  'Expédié'=>['En transit','En cours de livraison'], 'En transit'=>['En cours de livraison'], 'En cours de livraison'=>['Tentative échouée','Livré'],
  'Tentative échouée'=>['En transit','En cours de livraison'], 'Livré'=>[],
 ];
 public static function ensureAllowed(string $current,string $next): void {
  if(!in_array($next,self::NEXT[$current]??[],true)) throw ValidationException::withMessages(['status'=>'Cette étape ne peut pas suivre le statut actuel.']);
 }
}

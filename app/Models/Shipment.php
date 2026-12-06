<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Shipment extends Model {
 protected $guarded = [];
 protected function casts(): array { return ['estimated_delivery' => 'date', 'simulated' => 'boolean', 'estimated_arrival_at' => 'datetime', 'route_geometry' => 'array', 'simulation_started_at' => 'datetime', 'pickup_date' => 'date', 'draft_route_geometry' => 'array']; }
 public function deliveryWindow(): ?array {
  if (!$this->pickup_date) return null;
  return [$this->pickup_date->copy()->addWeekdays($this->delivery_min_days), $this->pickup_date->copy()->addWeekdays($this->delivery_max_days)];
 }
 public function reports(): HasMany { return $this->hasMany(DeliveryReport::class); }
 public function events(): HasMany { return $this->hasMany(ShipmentEvent::class)->orderByDesc('occurred_at')->orderByDesc('id'); }
}

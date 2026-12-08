<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use SoftDeletes;

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function partnerSite(): BelongsTo
    {
        return $this->belongsTo(PartnerSite::class);
    }

    protected $guarded = [];

    protected function casts(): array
    {
        return ['delivery_code_encrypted' => 'encrypted', 'estimated_delivery' => 'date', 'simulated' => 'boolean', 'estimated_arrival_at' => 'datetime', 'route_geometry' => 'array', 'simulation_started_at' => 'datetime', 'dispatched_at' => 'datetime', 'dispatch_email_accepted_at' => 'datetime', 'pickup_date' => 'date', 'draft_route_geometry' => 'array'];
    }

    public function deliveryWindow(): ?array
    {
        if (! $this->pickup_date) {
            return null;
        }

        return [$this->pickup_date->copy()->addWeekdays($this->delivery_min_days), $this->pickup_date->copy()->addWeekdays($this->delivery_max_days)];
    }

    public function deliveryProof(): HasOne
    {
        return $this->hasOne(DeliveryProof::class);
    }

    public function deliveryProofNotifications(): HasMany
    {
        return $this->hasMany(DeliveryProofNotification::class);
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class)->latest();
    }

    public function reports(): HasMany
    {
        return $this->hasMany(DeliveryReport::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ShipmentEvent::class)->orderByDesc('occurred_at')->orderByDesc('id');
    }
}

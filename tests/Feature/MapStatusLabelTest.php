<?php

namespace Tests\Feature;

use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapStatusLabelTest extends TestCase
{
    use RefreshDatabase;

    public function test_saved_position_does_not_show_the_removed_status_label(): void
    {
        $shipment = Shipment::create([
            'tracking_number' => 'KS-MAP-STATUS',
            'parcel_name' => 'Paket',
            'carrier' => 'ArkonaGo',
            'origin' => 'Malchow',
            'destination' => 'Berlin',
            'status' => 'En transit',
            'latitude' => 53.48,
            'longitude' => 12.42,
            'destination_latitude' => 52.52,
            'destination_longitude' => 13.40,
        ]);

        $this->get('/?sendungsnummer='.$shipment->tracking_number)
            ->assertOk()
            ->assertDontSee('Gespeicherte Position · nicht GPS-live')
            ->assertDontSee('Gespeicherte Position · kein Live-GPS');
    }
}

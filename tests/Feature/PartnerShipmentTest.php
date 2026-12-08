<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerShipmentTest extends TestCase
{
    use RefreshDatabase;

    private function shipment(string $tracking): Shipment
    {
        return Shipment::create(['tracking_number' => $tracking, 'parcel_name' => 'Paket', 'carrier' => 'ArkonaGo', 'origin' => 'Malchow', 'destination' => 'Berlin', 'status' => 'En préparation']);
    }

    public function test_admin_can_create_partners_sites_assign_and_change_old_shipments(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $this->actingAs($admin)->post(route('admin.partners.store'), ['name' => 'Partenaire A'])->assertSessionHasNoErrors();
        $partner = Partner::firstOrFail();
        $this->post(route('admin.partner-sites.store', $partner), ['name' => 'Boutique A', 'website' => 'https://exemple.de'])->assertSessionHasNoErrors();
        $site = $partner->sites()->firstOrFail();
        $shipment = $this->shipment('KS-OLD');
        $this->post(route('admin.shipments.source', $shipment), ['source_type' => 'partner', 'partner_id' => $partner->id, 'partner_site_id' => $site->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('shipments', ['id' => $shipment->id, 'source_type' => 'partner', 'partner_id' => $partner->id, 'partner_site_id' => $site->id]);
        $this->get(route('admin.index', ['partner_id' => $partner->id, 'partner_site_id' => $site->id]))->assertOk()->assertSee('KS-OLD')->assertSee('Boutique A');
        $this->post(route('admin.shipments.source', $shipment), ['source_type' => 'individual'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('shipments', ['id' => $shipment->id, 'source_type' => 'individual', 'partner_id' => null, 'partner_site_id' => null]);
    }

    public function test_unrelated_site_is_rejected_and_admin_routes_are_protected(): void
    {
        $a = Partner::create(['name' => 'A']);
        $b = Partner::create(['name' => 'B']);
        $site = $b->sites()->create(['name' => 'B site']);
        $shipment = $this->shipment('KS-PRIVATE');
        $client = User::factory()->create(['is_admin' => false, 'role' => 'customer']);
        $this->actingAs($client)->post(route('admin.shipments.source', $shipment), ['source_type' => 'individual'])->assertForbidden();
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $this->actingAs($admin)->post(route('admin.shipments.source', $shipment), ['source_type' => 'partner', 'partner_id' => $a->id, 'partner_site_id' => $site->id])->assertSessionHasErrors('partner_site_id');
        $this->assertNull($shipment->fresh()->source_type);
        $this->get(route('admin.index', ['source' => 'unassigned']))->assertOk()->assertSee('KS-PRIVATE');
    }
}

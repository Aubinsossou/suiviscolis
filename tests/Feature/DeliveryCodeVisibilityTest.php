<?php
namespace Tests\Feature;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
class DeliveryCodeVisibilityTest extends TestCase {
 use RefreshDatabase;
 public function test_admin_can_recover_active_code_but_other_roles_cannot_and_delivery_deletes_it(): void {
  $admin=User::factory()->create(['is_admin'=>true,'is_active'=>true]);$driver=User::factory()->create(['role'=>'driver','is_admin'=>false,'is_active'=>true]);
  $s=Shipment::create(['tracking_number'=>'KS-CODE-TEST','parcel_name'=>'Colis','origin'=>'Malchow','destination'=>'Berlin','carrier'=>'ArkonaGo','status'=>'En cours de livraison','driver_id'=>$driver->id,'delivery_min_days'=>1,'delivery_max_days'=>3]);
  $response=$this->actingAs($admin)->post(route('admin.delivery-code',$s));$response->assertRedirect()->assertSessionHas('delivery_code');$code=session('delivery_code.code');$s->refresh();$this->assertNotSame($code,$s->getRawOriginal('delivery_code_encrypted'));$this->assertTrue(Hash::check($code,$s->delivery_code_hash));
  $this->post(route('admin.delivery-code.show',$s))->assertRedirect()->assertSessionHas('delivery_code.code',$code);
  $this->actingAs($driver)->post(route('admin.delivery-code.show',$s))->assertForbidden();
  $this->post(route('driver.deliver',$s),['recipient_name'=>'Client','confirmation_code'=>$code])->assertRedirect()->assertSessionHasNoErrors();$s->refresh();$this->assertNull($s->getRawOriginal('delivery_code_encrypted'));$this->assertNull($s->delivery_code_hash);
  $this->actingAs($admin)->post(route('admin.delivery-code.show',$s))->assertSessionHasErrors('delivery_code');
 }
 public function test_older_hash_only_code_cannot_be_recovered(): void {
  $admin=User::factory()->create(['is_admin'=>true,'is_active'=>true]);$s=Shipment::create(['tracking_number'=>'KS-OLD','parcel_name'=>'Colis','origin'=>'Malchow','destination'=>'Berlin','carrier'=>'ArkonaGo','status'=>'En préparation','delivery_code_hash'=>Hash::make('123456'),'delivery_min_days'=>1,'delivery_max_days'=>3]);
  $this->actingAs($admin)->post(route('admin.delivery-code.show',$s))->assertSessionHasErrors('delivery_code');
 }
}

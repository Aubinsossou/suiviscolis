<?php
namespace Tests\Feature;
use App\Mail\ShipmentDispatched;
use App\Mail\AdminRouteStarted;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
class AdminShipmentWorkflowTest extends TestCase {
 use RefreshDatabase;
 private function setupRoute(): void {
  config(['services.geoapify.key'=>'test-key','mail.default'=>'smtp']);
  Http::fakeSequence()->push(['results'=>[['lat'=>53.48,'lon'=>12.42]]])->push(['results'=>[['lat'=>52.52,'lon'=>13.4]]])->push(['features'=>[['geometry'=>['type'=>'MultiLineString','coordinates'=>[[[12.42,53.48],[13.4,52.52]]]],'properties'=>['time'=>600]]]]);
 }
 private function fields(array $extra=[]): array {return array_merge(['parcel_name'=>'Spielzeug','carrier'=>'ArkonaGo','destination'=>'Alexanderplatz 1, 10178 Berlin, Allemagne','delivery_min_days'=>1,'delivery_max_days'=>3,'delivery_minutes'=>45,'recipient_email'=>'client@example.test'],$extra);}
 public function test_create_starts_the_previewed_route_and_sends_email_only_when_requested(): void {
  Mail::fake();$admin=User::factory()->create(['is_admin'=>true,'is_active'=>true]);$this->actingAs($admin);$this->setupRoute();
  $this->post(route('admin.store'),$this->fields(['route_token'=>(string)\Illuminate\Support\Str::uuid()]))->assertSessionHasErrors('route');$this->assertDatabaseCount('shipments',0);
  $response=$this->postJson(route('admin.route-preview'),['destination'=>$this->fields()['destination']]);$response->assertOk()->assertJsonPath('seconds',600);$token=$response->json('token');$preview=session('admin_route_preview');
  $this->post(route('admin.store'),$this->fields(['route_token'=>$token,'send_email'=>1]))->assertRedirect(route('admin.index'))->assertSessionHasNoErrors();$s=Shipment::firstOrFail();$this->assertSame('En cours de livraison',$s->status);$this->assertSame(2700,$s->simulation_duration_seconds);$this->assertCount(2,$s->route_geometry);Mail::assertSent(ShipmentDispatched::class,1);
  $this->withSession(['admin_route_preview'=>$preview])->post(route('admin.store'),$this->fields(['route_token'=>$token,'send_email'=>1]))->assertSessionHasErrors('route');$this->assertDatabaseCount('shipments',1);Mail::assertSent(ShipmentDispatched::class,1);
 }
 public function test_preview_cannot_be_used_after_changing_address_and_email_is_optional(): void {
  Mail::fake();$admin=User::factory()->create(['is_admin'=>true,'is_active'=>true]);$this->actingAs($admin);$this->setupRoute();$token=$this->postJson(route('admin.route-preview'),['destination'=>$this->fields()['destination']])->json('token');
  $this->post(route('admin.store'),$this->fields(['route_token'=>$token,'destination'=>'Adresse différente, Allemagne']))->assertSessionHasErrors('route');$this->assertDatabaseCount('shipments',0);
  $this->post(route('admin.store'),$this->fields(['route_token'=>$token,'recipient_email'=>null]))->assertSessionHasNoErrors();Mail::assertNotSent(ShipmentDispatched::class);Mail::assertSent(AdminRouteStarted::class,1);
 }
 public function test_new_shipment_can_be_assigned_to_a_partner_site(): void {
  Mail::fake();$admin=User::factory()->create(['is_admin'=>true,'is_active'=>true]);$this->actingAs($admin);$this->setupRoute();
  $partner=\App\Models\Partner::create(['name'=>'Partenaire']);$site=$partner->sites()->create(['name'=>'Boutique']);
  $token=$this->postJson(route('admin.route-preview'),['destination'=>$this->fields()['destination']])->json('token');
  $this->post(route('admin.store'),$this->fields(['route_token'=>$token,'source_type'=>'partner','partner_id'=>$partner->id,'partner_site_id'=>$site->id]))->assertSessionHasNoErrors();
  $this->assertDatabaseHas('shipments',['partner_id'=>$partner->id,'partner_site_id'=>$site->id,'source_type'=>'partner']);
 }
 public function test_only_admin_can_delete_and_restore_without_losing_history(): void {
  $admin=User::factory()->create(['is_admin'=>true,'is_active'=>true]);$client=User::factory()->create(['role'=>'customer','is_admin'=>false,'is_active'=>true]);
  $s=Shipment::create(['tracking_number'=>'KS-ARCHIVE','parcel_name'=>'Test','origin'=>'Malchow','destination'=>'Berlin','carrier'=>'ArkonaGo','status'=>'En transit']);$s->events()->create(['status'=>'En transit','description'=>'Test','occurred_at'=>now()]);
  $this->actingAs($client)->delete(route('admin.shipments.delete',$s))->assertForbidden();$this->actingAs($admin)->delete(route('admin.shipments.delete',$s))->assertRedirect();$this->assertSoftDeleted('shipments',['id'=>$s->id]);$this->get('/?sendungsnummer=KS-ARCHIVE')->assertOk()->assertSee('Keine Sendung mit der Nummer');
  $this->get(route('admin.shipments.trash'))->assertOk()->assertSee('KS-ARCHIVE');$this->post(route('admin.shipments.restore',$s->id))->assertRedirect();$this->assertNotNull(Shipment::find($s->id));$this->assertSame(1,$s->events()->count());
 }
}

<?php
namespace Tests\Feature;
use App\Models\Shipment;
use App\Models\User;
use App\Mail\ShipmentStatusUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
class DeliveryOperationsTest extends TestCase {
 use RefreshDatabase;
 private function shipment(array $extra=[]): Shipment { return Shipment::create(array_merge(['tracking_number'=>'KS-SECRET-123','parcel_name'=>'Contenu privé','origin'=>'Dépôt privé','destination'=>'Adresse privée 123','carrier'=>'Kinderschatz','status'=>'En préparation','postal_code_hash'=>Hash::make('26892'),'delivery_min_days'=>1,'delivery_max_days'=>3],$extra)); }
 public function test_public_tracking_shows_details_and_map_without_postal_code(): void {
  $s=$this->shipment(['postal_code_hash'=>null]);$this->get('/?tracking='.$s->tracking_number)->assertOk()->assertSee('Adresse privée 123')->assertSee('Contenu privé')->assertSee('id="map"',false)->assertDontSee('Pour protéger les informations de livraison');
 }
 public function test_driver_cannot_access_another_drivers_shipment_or_admin(): void {
  $assigned=User::factory()->create(['role'=>'driver','is_admin'=>false]);$other=User::factory()->create(['role'=>'driver','is_admin'=>false]);$s=$this->shipment(['driver_id'=>$assigned->id]);
  $this->actingAs($other)->post(route('driver.event',$s),['status'=>'En transit'])->assertForbidden();$this->actingAs($other)->get(route('admin.index'))->assertForbidden();$this->assertDatabaseMissing('shipment_events',['shipment_id'=>$s->id,'status'=>'En transit']);
 }
 public function test_driver_delivery_creates_a_single_attributed_record(): void {
  $driver=User::factory()->create(['role'=>'driver','is_admin'=>false]);$s=$this->shipment(['driver_id'=>$driver->id,'status'=>'En cours de livraison','delivery_code_hash'=>Hash::make('123456')]);$this->actingAs($driver)->post(route('driver.deliver',$s),['recipient_name'=>'Personne test','confirmation_code'=>'123456'])->assertRedirect();
  $this->assertDatabaseHas('delivery_proofs',['shipment_id'=>$s->id,'driver_id'=>$driver->id,'recipient_name'=>'Personne test']);$this->assertDatabaseHas('shipment_events',['shipment_id'=>$s->id,'actor_id'=>$driver->id,'status'=>'Livré']);
  $this->actingAs($driver)->post(route('driver.deliver',$s),['recipient_name'=>'Autre','confirmation_code'=>'123456'])->assertRedirect();$this->assertDatabaseCount('delivery_proofs',1);
 }
 public function test_recipient_can_request_delivery_change_using_tracking_number(): void {
  $s=$this->shipment();$this->post(route('tracking.request',$s->tracking_number),['type'=>'instruction','message'=>'Merci de sonner à la porte.','postal_code'=>'26892'])->assertRedirect()->assertSessionHasNoErrors();$this->assertDatabaseHas('delivery_requests',['shipment_id'=>$s->id,'status'=>'nouveau']);
 }
 public function test_status_email_requires_opt_in(): void {
  Mail::fake();config(['mail.default'=>'smtp']);$driver=User::factory()->create(['role'=>'driver','is_admin'=>false]);$s=$this->shipment(['driver_id'=>$driver->id,'recipient_email'=>'test@example.test','status_notifications'=>false]);
  $this->actingAs($driver)->post(route('driver.event',$s),['status'=>'Pris en charge'])->assertRedirect();Mail::assertNothingSent();
  $s->update(['status_notifications'=>true]);$this->actingAs($driver)->post(route('driver.event',$s),['status'=>'En transit'])->assertRedirect();Mail::assertSent(ShipmentStatusUpdated::class,1);
 }
 public function test_admin_can_render_a_barcode_label(): void {
  $admin=User::factory()->create(['is_admin'=>true]);$s=$this->shipment();$this->actingAs($admin)->get(route('admin.label',$s))->assertOk()->assertSee('<svg',false)->assertSee($s->tracking_number);
 }

 public function test_customer_registration_and_email_verification(): void {
  \Illuminate\Support\Facades\Notification::fake();
  $this->post(route('account.register'),['name'=>'Client Test','email'=>'client@example.test','password'=>'motdepassefort2026','password_confirmation'=>'motdepassefort2026'])->assertRedirect(route('account.index'));
  $user=User::where('email','client@example.test')->firstOrFail();$this->assertFalse($user->hasVerifiedEmail());
  \Illuminate\Support\Facades\Notification::assertSentTo($user,\Illuminate\Auth\Notifications\VerifyEmail::class);
  $url=\Illuminate\Support\Facades\URL::temporarySignedRoute('verification.verify',now()->addHour(),['id'=>$user->id,'hash'=>sha1($user->getEmailForVerification())]);
  $this->actingAs($user)->get($url)->assertRedirect(route('account.index'));$this->assertTrue($user->fresh()->hasVerifiedEmail());
 }
 public function test_customer_password_reset_requires_valid_token(): void {
  $user=User::factory()->create(['role'=>'customer','is_admin'=>false]);$token=\Illuminate\Support\Facades\Password::broker()->createToken($user);
  $this->post(route('password.update'),['email'=>$user->email,'token'=>$token,'password'=>'nouveaumotdepasse2026','password_confirmation'=>'nouveaumotdepasse2026'])->assertRedirect(route('account.login'));
  $this->assertTrue(Hash::check('nouveaumotdepasse2026',$user->fresh()->password));
 }
 public function test_employee_and_driver_permissions_are_separate(): void {
  $employee=User::factory()->create(['role'=>'employee','is_admin'=>false]);
  $this->actingAs($employee)->get(route('employee.index'))->assertOk();$this->actingAs($employee)->get(route('driver.index'))->assertForbidden();$this->actingAs($employee)->get(route('admin.index'))->assertForbidden();
 }
 public function test_incorrect_confirmation_code_does_not_deliver_the_parcel(): void {
  $driver=User::factory()->create(['role'=>'driver','is_admin'=>false]);$s=$this->shipment(['driver_id'=>$driver->id,'status'=>'En cours de livraison','delivery_code_hash'=>Hash::make('123456')]);
  $this->actingAs($driver)->post(route('driver.deliver',$s),['recipient_name'=>'Client','confirmation_code'=>'654321'])->assertRedirect()->assertSessionHasErrors('confirmation_code');
  $this->assertDatabaseMissing('delivery_proofs',['shipment_id'=>$s->id]);$this->assertSame('En cours de livraison',$s->fresh()->status);
 }
 public function test_delivery_proof_is_restricted_to_verified_matching_customer(): void {
  $driver=User::factory()->create(['role'=>'driver','is_admin'=>false]);$customer=User::factory()->create(['role'=>'customer','is_admin'=>false,'email'=>'client@example.test']);$other=User::factory()->create(['role'=>'customer','is_admin'=>false]);$s=$this->shipment(['driver_id'=>$driver->id,'recipient_email'=>$customer->email]);
  \App\Models\DeliveryProof::create(['shipment_id'=>$s->id,'driver_id'=>$driver->id,'recipient_name'=>'Destinataire','verification_method'=>'code','delivered_at'=>now()]);
  $this->get(route('tracking.proof',$s->tracking_number))->assertForbidden();$this->actingAs($other)->get(route('tracking.proof',$s->tracking_number))->assertForbidden();$this->actingAs($customer)->get(route('tracking.proof',$s->tracking_number))->assertOk()->assertSee('Bestätigungscode geprüft');
 }
 public function test_starting_a_tour_only_sends_email_when_checkbox_is_selected(): void {
  Mail::fake();config(['mail.default'=>'smtp']);$admin=User::factory()->create(['is_admin'=>true]);$draft=['draft_route_geometry'=>[[52.58,13.58],[52.6,13.6]],'draft_route_seconds'=>600,'draft_destination_latitude'=>52.6,'draft_destination_longitude'=>13.6];
  $first=$this->shipment($draft);$this->actingAs($admin)->post(route('admin.delivery.start',$first),['delivery_minutes'=>30])->assertRedirect();Mail::assertNotSent(\App\Mail\ShipmentDispatched::class);Mail::assertSent(\App\Mail\AdminRouteStarted::class,1);
  $second=$this->shipment(array_merge($draft,['tracking_number'=>'KS-MAIL-SECOND']));$this->actingAs($admin)->post(route('admin.delivery.start',$second),['delivery_minutes'=>30,'send_email'=>1,'recipient_email'=>'client@example.test'])->assertRedirect();Mail::assertSent(\App\Mail\ShipmentDispatched::class,1);Mail::assertSent(\App\Mail\AdminRouteStarted::class,2);
 }
 public function test_delivery_code_is_required_and_can_only_be_used_once(): void {
  $driver=User::factory()->create(['role'=>'driver','is_admin'=>false]);$s=$this->shipment(['driver_id'=>$driver->id,'status'=>'En cours de livraison','delivery_code_hash'=>Hash::make('246810')]);
  $this->actingAs($driver)->post(route('driver.deliver',$s),['recipient_name'=>'Client','confirmation_code'=>'246810'])->assertRedirect();$this->assertNull($s->fresh()->delivery_code_hash);
  $this->assertDatabaseHas('delivery_proofs',['shipment_id'=>$s->id,'verification_method'=>'code']);
 }
 public function test_delivery_cannot_be_marked_before_a_tour(): void {
  $driver=User::factory()->create(['role'=>'driver','is_admin'=>false]);$s=$this->shipment(['driver_id'=>$driver->id,'delivery_code_hash'=>Hash::make('246810')]);
  $this->actingAs($driver)->post(route('driver.deliver',$s),['recipient_name'=>'Client','confirmation_code'=>'246810'])->assertRedirect()->assertSessionHasErrors('status');
  $this->assertDatabaseMissing('delivery_proofs',['shipment_id'=>$s->id]);
 }
 public function test_dispatch_document_requires_admin_login(): void {
  $s=$this->shipment();$this->get(route('admin.shipments.document',$s))->assertRedirect(route('login'));$admin=User::factory()->create(['is_admin'=>true]);$this->actingAs($admin)->get(route('admin.shipments.document',$s))->assertOk()->assertSee('Versandnachweis')->assertSee('images/arkonago.png')->assertDontSee('freundlicher')->assertDontSee('kinderschatz')->assertDontSee('Handelsrechnung')->assertDontSee('Nachweis der Übergabe');
 }
 public function test_thermal_dispatch_receipt_is_admin_only_and_shows_shipment_details(): void {
  $s=$this->shipment();$url=route('admin.shipments.document',['shipment'=>$s,'format'=>'thermal']);
  $this->get($url)->assertRedirect(route('login'));
  $admin=User::factory()->create(['is_admin'=>true]);
  $this->actingAs($admin)->get($url)->assertOk()->assertSee('58mm 210mm')->assertSee('lang="de"',false)->assertSee('Versandnachweis')->assertSee($s->tracking_number)->assertSee('Contenu privé')->assertSee('Adresse privée 123')->assertDontSee('Handelsrechnung');
 }

 public function test_only_verified_customer_sees_shipments_matching_email(): void {
  $user=User::factory()->unverified()->create(['role'=>'customer','is_admin'=>false,'email'=>'client@example.test']);$this->shipment(['recipient_email'=>$user->email]);
  $this->actingAs($user)->get(route('account.index'))->assertDontSee('KS-SECRET-123');
  $user->forceFill(['email_verified_at'=>now()])->save();$this->actingAs($user)->get(route('account.index'))->assertSee('KS-SECRET-123');
  $other=User::factory()->create(['role'=>'customer','is_admin'=>false]);$this->actingAs($other)->get(route('account.index'))->assertDontSee('KS-SECRET-123');
 }

 public function test_deactivated_driver_cannot_access_their_workspace(): void {
  $driver=User::factory()->create(['role'=>'driver','is_admin'=>false,'is_active'=>false]);$this->actingAs($driver)->get(route('driver.index'))->assertForbidden();
 }

 public function test_admin_can_deactivate_a_staff_account(): void {
  $admin=User::factory()->create(['is_admin'=>true]);$driver=User::factory()->create(['role'=>'driver','is_admin'=>false,'is_active'=>true]);
  $this->actingAs($admin)->post(route('admin.staff.activation',$driver),['is_active'=>0])->assertRedirect();$this->assertFalse((bool)$driver->fresh()->is_active);
  $this->actingAs($driver->fresh())->get(route('driver.index'))->assertForbidden();
 }

 public function test_admin_dashboard_shows_printable_receipt_and_team_controls(): void {
  $admin=User::factory()->create(['is_admin'=>true]);$this->shipment();
  $this->actingAs($admin)->get(route('admin.index'))->assertOk()->assertSee('Imprimer le justificatif d’expédition')->assertSee('Créer un compte d’équipe');
 }

 public function test_delivery_change_rejects_wrong_missing_or_unconfigured_postal_code(): void {
  $s=$this->shipment();$data=['type'=>'instruction','message'=>'Veuillez sonner à la porte.'];
  $this->post(route('tracking.request',$s->tracking_number),$data)->assertRedirect()->assertSessionHasErrors('postal_code');
  $this->post(route('tracking.request',$s->tracking_number),$data+['postal_code'=>'99999'])->assertRedirect()->assertSessionHasErrors('postal_code');
  $s->update(['postal_code_hash'=>null]);$this->post(route('tracking.request',$s->tracking_number),$data+['postal_code'=>'26892'])->assertRedirect()->assertSessionHasErrors('postal_code');
  $this->assertDatabaseCount('delivery_requests',0);$this->get('/?tracking='.$s->tracking_number)->assertOk()->assertSee('Adresse privée 123');
 }
 public function test_admin_can_set_postal_code_for_delivery_change(): void {
  $admin=User::factory()->create(['is_admin'=>true]);$s=$this->shipment(['postal_code_hash'=>null]);$this->actingAs($admin)->post(route('admin.postal',$s),['postal_code'=>'26 892'])->assertRedirect();
  $this->assertTrue(Hash::check('26892',$s->fresh()->postal_code_hash));
 }

 public function test_public_account_and_staff_authentication_pages_render(): void {
  foreach (['account.login','account.register','password.request','driver.login','employee.login','login'] as $name) {
   $this->get(route($name))->assertOk();
  }
 }

 public function test_customer_and_admin_have_separate_login_urls_and_permissions(): void {
  $customer=User::factory()->create(['email'=>'customer@example.test','role'=>'customer','is_admin'=>false,'password'=>Hash::make('motdepassefort2026')]);
  $this->get('/admin')->assertRedirect(route('login'));$this->post('/admin/login',['email'=>$customer->email,'password'=>'motdepassefort2026'])->assertSessionHasErrors('email');$this->assertGuest();
  $this->post(route('account.login'),['email'=>$customer->email,'password'=>'motdepassefort2026'])->assertRedirect(route('account.index'));$this->assertAuthenticatedAs($customer);$this->get('/admin')->assertForbidden();
 }
 public function test_admin_login_is_separate_from_customer_login(): void {
  $admin=User::factory()->create(['email'=>'admin@example.test','is_admin'=>true,'password'=>Hash::make('motdepassefort2026')]);
  $this->post(route('account.login'),['email'=>$admin->email,'password'=>'motdepassefort2026'])->assertSessionHasErrors('email');$this->assertGuest();
  $this->post('/admin/login',['email'=>$admin->email,'password'=>'motdepassefort2026'])->assertRedirect(route('admin.index'));$this->assertAuthenticatedAs($admin);$this->get('/admin')->assertOk();
 }
}

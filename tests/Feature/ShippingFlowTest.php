<?php
namespace Tests\Feature;
use App\Models\ShippingRate;
use App\Models\ShippingRequest;
use App\Models\User;
use App\Mail\AdminShippingRequested;
use Database\Seeders\ShippingRateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
class ShippingFlowTest extends TestCase {
 use RefreshDatabase;
 protected function setUp(): void {parent::setUp();$this->seed(ShippingRateSeeder::class);}
 private function customer(): User {return User::factory()->create(['role'=>'customer','is_admin'=>false,'is_active'=>true,'email'=>'client@example.test','password'=>Hash::make('motdepassefort2026')]);}
 private function details(array $changes=[]): array {return array_merge(['sender_name'=>'Expéditeur Test','sender_email'=>'client@example.test','sender_phone'=>'+4930123456','sender_address'=>'1 Rue Exemple','sender_postal_code'=>'17213','sender_city'=>'Malchow','sender_country'=>'DE','recipient_name'=>'Destinataire Test','recipient_email'=>'dest@example.test','recipient_phone'=>'+4949123456','recipient_address'=>'17 Rue Exemple','recipient_postal_code'=>'26892','recipient_city'=>'Dörpen','recipient_country'=>'DE','contents'=>'Jouet','weight_kg'=>'5','length_cm'=>'60','width_cm'=>'40','height_cm'=>'40','notes'=>'Sonner à la porte'], $changes);}
 public function test_guest_is_redirected_to_customer_login_then_shipping_page(): void {
  $this->get(route('shipping.form'))->assertRedirect(route('account.login'));$user=$this->customer();$this->post(route('account.login'),['email'=>$user->email,'password'=>'motdepassefort2026'])->assertRedirect(route('shipping.form'));$this->get(route('shipping.form'))->assertOk()->assertSee('6,99')->assertSee('10,99');
 }
 public function test_customer_can_calculate_review_and_confirm_a_small_parcel_only_once(): void {
  $user=$this->customer();$this->actingAs($user)->post(route('shipping.quote'),$this->details(['price_cents'=>1]))->assertRedirect(route('shipping.review'))->assertSessionHas('shipping_quote.price_cents',699);
  $this->get(route('shipping.review'))->assertOk()->assertSee('6,99')->assertSee('inkl. MwSt.');$this->post(route('shipping.confirm'))->assertRedirect(route('shipping.confirmation'));$this->assertDatabaseHas('shipping_requests',['user_id'=>$user->id,'price_cents'=>699,'tax_type'=>'TTC','status'=>'nouvelle']);
  $this->get(route('shipping.confirmation'))->assertOk()->assertSee('Anfrage gespeichert');$this->post(route('shipping.confirm'))->assertRedirect(route('shipping.form'));$this->assertDatabaseCount('shipping_requests',1);
 }
 public function test_all_shipping_contact_details_and_notes_are_required(): void {
  $this->actingAs($this->customer())->post(route('shipping.quote'),$this->details(['sender_phone'=>'','recipient_email'=>'','recipient_phone'=>'','notes'=>'']))->assertSessionHasErrors(['sender_phone','recipient_email','recipient_phone','notes']);
  $this->assertDatabaseCount('shipping_requests',0);
 }
 public function test_larger_parcels_use_the_higher_rate_and_oversized_items_are_rejected(): void {
  $this->actingAs($this->customer())->post(route('shipping.quote'),$this->details(['weight_kg'=>'3','length_cm'=>'80']))->assertRedirect(route('shipping.review'))->assertSessionHas('shipping_quote.price_cents',1099);
  $this->post(route('shipping.quote'),$this->details(['weight_kg'=>'20.01']))->assertSessionHasErrors('rate');$this->assertDatabaseCount('shipping_requests',0);
 }
 public function test_german_domestic_prices_do_not_apply_to_cross_border_shipments(): void {
  $this->actingAs($this->customer())->post(route('shipping.quote'),$this->details(['sender_country'=>'FR']))->assertRedirect()->assertSessionHasErrors('rate');$this->assertDatabaseCount('shipping_requests',0);
 }
 public function test_repeated_confirmation_with_same_quote_does_not_duplicate_request(): void {
  Mail::fake(); config(['mail.delivery_admin_address'=>'admin@example.test']);
  $user=$this->customer();$this->actingAs($user)->post(route('shipping.quote'),$this->details())->assertRedirect();$quote=session('shipping_quote');
  $this->post(route('shipping.confirm'))->assertRedirect(route('shipping.confirmation'));$this->withSession(['shipping_quote'=>$quote])->post(route('shipping.confirm'))->assertRedirect(route('shipping.confirmation'));$this->assertDatabaseCount('shipping_requests',1);
  Mail::assertSent(AdminShippingRequested::class, fn ($mail) => $mail->hasTo('admin@example.test') && $mail->order->reference === ShippingRequest::first()->reference);
  Mail::assertSent(AdminShippingRequested::class, 1);
 }
 public function test_admin_can_update_rate_and_new_quotes_use_the_new_price(): void {
  $admin=User::factory()->create(['is_admin'=>true,'is_active'=>true]);$rate=ShippingRate::where('price_cents',699)->firstOrFail();
  $this->actingAs($admin)->post(route('admin.rates.update',$rate),['name'=>'Petit colis Allemagne','origin_country'=>'DE','destination_country'=>'DE','min_weight_kg'=>'0.01','max_weight_kg'=>'5','max_length_cm'=>'60','max_width_cm'=>'40','max_height_cm'=>'40','price_eur'=>'7.49','tax_type'=>'TTC'])->assertRedirect()->assertSessionHasNoErrors();
  $this->actingAs($this->customer())->post(route('shipping.quote'),$this->details())->assertRedirect()->assertSessionHas('shipping_quote.price_cents',749);
 }
 public function test_price_changes_require_new_quote_before_confirmation(): void {
  $this->actingAs($this->customer())->post(route('shipping.quote'),$this->details())->assertRedirect(route('shipping.review'));ShippingRate::where('price_cents',699)->update(['price_cents'=>899]);
  $this->post(route('shipping.confirm'))->assertRedirect(route('shipping.form'))->assertSessionHasErrors('rate');$this->assertDatabaseCount('shipping_requests',0);
 }
 public function test_admin_converts_a_request_once_and_client_sees_tracking_reference(): void {
  $client=$this->customer();$this->actingAs($client)->post(route('shipping.quote'),$this->details())->assertRedirect();$this->post(route('shipping.confirm'))->assertRedirect();$order=ShippingRequest::firstOrFail();
  $admin=User::factory()->create(['is_admin'=>true,'is_active'=>true]);$this->actingAs($admin)->get(route('admin.shipping'))->assertOk()->assertSee($order->reference);
  $this->post(route('admin.shipping.convert',$order),['origin_mode'=>'sender'])->assertRedirect()->assertSessionHasNoErrors();$order->refresh();$this->assertNotNull($order->shipment_id);$this->assertTrue(Hash::check('26892',$order->shipment->postal_code_hash));$this->assertStringContainsString('1 Rue Exemple',$order->shipment->origin);
  $this->post(route('admin.shipping.convert',$order),['origin_mode'=>'sender'])->assertRedirect()->assertSessionHasErrors('shipping');$this->assertDatabaseCount('shipments',1);
  $this->actingAs($client)->get(route('account.index'))->assertOk()->assertSee($order->reference)->assertSee($order->shipment->tracking_number);
 }
 public function test_depot_receipt_payment_and_document_are_separate_steps(): void {
  $client=$this->customer();$this->actingAs($client)->post(route('shipping.quote'),$this->details())->assertRedirect();$this->post(route('shipping.confirm'))->assertRedirect();$order=ShippingRequest::firstOrFail();
  $this->get(route('shipping.document',$order))->assertOk()->assertSee('nicht um eine Rechnung');
  $other=User::factory()->create(['role'=>'customer','is_admin'=>false,'is_active'=>true]);$this->actingAs($other)->get(route('shipping.document',$order))->assertForbidden();
  $admin=User::factory()->create(['is_admin'=>true,'is_active'=>true]);$this->actingAs($admin)->post(route('admin.shipping.paid',$order))->assertSessionHasErrors('shipping');
  $this->post(route('admin.shipping.convert',$order),['origin_mode'=>'malchow'])->assertSessionHasNoErrors();$order->refresh();$this->assertSame('En préparation',$order->shipment->status);
  $this->post(route('admin.shipping.paid',$order))->assertSessionHasNoErrors();$order->refresh();$this->assertNotNull($order->paid_at);$this->assertEquals($admin->id,$order->paid_recorded_by);
  $this->post(route('admin.shipping.receive',$order))->assertSessionHasNoErrors();$order->shipment->refresh();$this->assertSame('Pris en charge',$order->shipment->status);
  $this->post(route('admin.shipping.receive',$order))->assertSessionHasErrors('status');$this->assertEquals(1,$order->shipment->events()->where('status','Pris en charge')->count());
 }
 public function test_rate_configuration_requires_an_admin(): void {
  $client=$this->customer();$this->actingAs($client)->get(route('admin.shipping'))->assertForbidden();
 }
 public function test_shipping_link_is_present_on_client_pages(): void {
  $this->get('/')->assertOk()->assertSee('Versenden Sie ein Paket');$this->get(route('account.login'))->assertOk()->assertSee('Versenden Sie ein Paket');$this->get(route('legal.show','impressum'))->assertOk()->assertSee('Versenden Sie ein Paket');
 }
}

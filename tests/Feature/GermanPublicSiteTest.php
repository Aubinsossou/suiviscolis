<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class GermanPublicSiteTest extends TestCase {
 use RefreshDatabase;
 public function test_public_pages_and_legacy_redirects_use_german_paths(): void {
  $this->get('/')->assertOk()->assertSee('lang="de"',false)->assertSee('Mein Paket verfolgen');
  $this->get('/contact')->assertRedirect('/kontakt');$this->get('/expedier')->assertRedirect('/versand');$this->get('/informations/confidentialite')->assertRedirect(route('legal.show','datenschutz'));
  foreach(array_keys(config('legal-routes')) as $slug) $this->get(route('legal.show',$slug))->assertOk()->assertSee('lang="de"',false);
  $this->get(route('contact.form'))->assertOk()->assertSee('Kontakt');
  $this->get(route('legal.show','impressum'))->assertOk()->assertSee('Wolfram Kamprad')->assertSee('Geschäftsführer');
 }
 public function test_shipping_validation_messages_are_german(): void {
  $user=User::factory()->create(['role'=>'customer','is_admin'=>false,'is_active'=>true]);
  $this->actingAs($user)->from(route('shipping.form'))->post(route('shipping.quote'),[])->assertSessionHasErrors(['sender_name','recipient_email']);
  $errors=session('errors')->getBag('default');$this->assertStringContainsString('erforderlich',$errors->first('sender_name'));
 }
}

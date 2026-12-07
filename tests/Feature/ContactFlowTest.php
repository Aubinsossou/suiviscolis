<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ContactFlowTest extends TestCase {
 use RefreshDatabase;
 public function test_pages_and_distinct_footer_links_render(): void {
  $this->get(route('contact.form'))->assertOk()->assertSee('kontakt@arkonago.de')->assertSee('Nachricht senden');
  $this->get(route('contact.professional'))->assertOk()->assertSee('Name der Firma');
  $this->get(route('legal.show','partnerschaften'))->assertOk()->assertSee('Schlagen Sie eine Partnerschaft vor');
  $this->get(route('legal.show','ueber-uns'))->assertOk()->assertSee('Wer sind wir?');
 }
 public function test_business_contact_has_its_own_page_and_is_recorded_separately(): void {
  $this->get(route('contact.business'))->assertOk()->assertSee('Ihre Geschäftskundenfrage')->assertSee('Name der Firma');
  $data=['type'=>'contact_professionnel','name'=>'Jean Exemple','email'=>'client@example.test','phone'=>'0123456789','company'=>'Exemple GmbH','subject'=>'Question','message'=>'Question concernant notre livraison professionnelle.','privacy'=>'1'];
  $this->post(route('contact.store'),array_merge($data,['company'=>'']))->assertSessionHasErrors('company');
  $this->post(route('contact.store'),$data)->assertRedirect(route('contact.business'));
  $this->assertDatabaseHas('contact_requests',['type'=>'contact_professionnel','company'=>'Exemple GmbH']);
  $admin=User::factory()->create(['is_admin'=>true,'is_active'=>true]);$this->actingAs($admin)->get(route('admin.contacts'))->assertOk()->assertSee('Contact professionnel');
 }
 public function test_professional_request_is_validated_saved_and_accessible_only_to_admin(): void {
  $data=['type'=>'professionnel','name'=>'Jean Exemple','email'=>'client@example.test','phone'=>'0123456789','company'=>'Exemple GmbH','subject'=>'Livraisons','message'=>'Nous souhaitons expédier des colis chaque semaine.','privacy'=>'1'];
  $this->post(route('contact.store'),array_merge($data,['company'=>'']))->assertSessionHasErrors('company');
  $this->post(route('contact.store'),$data)->assertRedirect(route('contact.professional'))->assertSessionHas('contact_success');
  $this->assertDatabaseHas('contact_requests',['company'=>'Exemple GmbH','status'=>'nouveau']);
  $client=User::factory()->create(['role'=>'customer','is_admin'=>false]);$this->actingAs($client)->get(route('admin.contacts'))->assertForbidden();
  $admin=User::factory()->create(['is_admin'=>true,'is_active'=>true]);$this->actingAs($admin)->get(route('admin.contacts'))->assertOk()->assertSee('Exemple GmbH');
  $contact=\App\Models\ContactRequest::firstOrFail();$this->post(route('admin.contacts.status',$contact),['status'=>'traite'])->assertRedirect();$this->assertDatabaseHas('contact_requests',['id'=>$contact->id,'status'=>'traite']);
 }
}

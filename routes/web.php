<?php
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

Route::get('/robots.txt', function () {
 $base=rtrim(config('seo.site_url'), '/');
 return response("User-agent: *\nAllow: /\nSitemap: {$base}/sitemap.xml\n", 200)->header('Content-Type', 'text/plain; charset=UTF-8');
});
Route::get('/sitemap.xml', function () {
 $base=rtrim(config('seo.site_url'), '/');
 return response()->view('sitemap', ['base'=>$base])->header('Content-Type', 'application/xml; charset=UTF-8');
});

Route::get('/dhl', function () {
 $html = file_get_contents(resource_path('views/dhl-source.html'));
 $html = preg_replace('/<head(\s[^>]*)?>/i', '$0<base href="https://www.dhl.de/">', $html, 1);
 return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8')->header('Content-Security-Policy', 'sandbox allow-scripts allow-forms allow-popups allow-top-navigation-by-user-activation');
})->name('dhl.preview');

Route::get('/', function (Request $request) {
 $number = strtoupper(trim((string) $request->query('sendungsnummer', $request->query('tracking', ''))));
 $shipment = $number ? Shipment::with('events')->where('tracking_number', $number)->first() : null;

 $window=$shipment?->deliveryWindow();
 $etaFallback=$window ? 'Vom '.$window[0]->format('d.m.Y').' bis '.$window[1]->format('d.m.Y') : ($shipment?->estimated_delivery?->format('d/m/Y') ?? 'Noch zu bestätigen');
 $mapData=$shipment ? ['name'=>$shipment->parcel_name ?: 'Paket '.$shipment->tracking_number, 'originFallback'=>$shipment->origin === 'Karl-Marx-Straße 5, 16356 Ahrensfelde, Allemagne', 'origin'=>str_replace(', Allemagne', ', Deutschland', $shipment->origin), 'destination'=>str_replace(', Allemagne', ', Deutschland', $shipment->destination), 'lat'=>$shipment->latitude === null ? null : (float)$shipment->latitude, 'lng'=>$shipment->longitude === null ? null : (float)$shipment->longitude, 'destApprox'=>(bool)$shipment->destination_approximate, 'destLat'=>$shipment->destination_latitude === null ? null : (float)$shipment->destination_latitude, 'destLng'=>$shipment->destination_longitude === null ? null : (float)$shipment->destination_longitude, 'route'=>$shipment->route_geometry, 'started'=>$shipment->simulation_started_at?->toIso8601String(), 'duration'=>$shipment->simulation_duration_seconds] : null;
 $organization=['@context'=>'https://schema.org','@type'=>'Organization','name'=>'ArkonaGo','url'=>rtrim(config('seo.site_url'),'/').'/', 'logo'=>rtrim(config('seo.site_url'),'/').'/images/arkonago.png'];
 return view('tracking', compact('number', 'shipment', 'etaFallback', 'mapData', 'organization') + ['searched' => $number !== '']);
})->name('tracking');

Route::post('/sendung/{shipment:tracking_number}/anfrage', function(Request $request, Shipment $shipment) {
 $validator=\Illuminate\Support\Facades\Validator::make($request->all(),['type'=>'required|in:changement_date,instruction','requested_date'=>'nullable|date|after_or_equal:today|required_if:type,changement_date','message'=>'required|string|min:5|max:1000','postal_code'=>'required|string|min:2|max:20|regex:/^[\pL\pN][\pL\pN\s-]*$/u']);
 if($validator->fails()) return redirect()->route('tracking',['sendungsnummer'=>$shipment->tracking_number])->withErrors($validator)->withInput($request->except('postal_code'))->withFragment('anfrage');
 $data=$validator->validated();$postal=strtoupper(preg_replace('/[\s-]+/u','',trim($data['postal_code'])));
 if(!$shipment->postal_code_hash || !Hash::check($postal,$shipment->postal_code_hash)) return redirect()->route('tracking',['sendungsnummer'=>$shipment->tracking_number])->withErrors(['postal_code'=>'Die Überprüfung ist fehlgeschlagen. Bitte prüfen Sie die Postleitzahl oder kontaktieren Sie den Kundenservice.'])->withInput($request->except('postal_code'))->withFragment('anfrage');
 unset($data['postal_code']); \App\Models\DeliveryRequest::create($data+['shipment_id'=>$shipment->id]);
 return redirect()->route('tracking',['sendungsnummer'=>$shipment->tracking_number])->with('report_success','Ihre Anfrage wurde gespeichert und wird von unserem Team geprüft.')->withFragment('karte');
})->middleware('throttle:5,10')->name('tracking.request');

Route::get('/sendung/{shipment:tracking_number}/zustellnachweis', function(Request $request, Shipment $shipment) {
 $user=$request->user();
 abort_unless($user && $user->role==='customer' && $user->is_active && $user->hasVerifiedEmail() && $shipment->recipient_email && strcasecmp($user->email,$shipment->recipient_email)===0,403);
 $proof=\App\Models\DeliveryProof::where('shipment_id',$shipment->id)->firstOrFail();$driver=User::find($proof->driver_id);
 return response()->view('admin.delivery-proof',compact('shipment','proof','driver'))->header('Cache-Control','private, no-store');
})->name('tracking.proof');

Route::get('/informationen/{slug}', function (string $slug) { $key=config('legal-routes.'.$slug); $page=$key ? config('legal.'.$key) : null; abort_unless(is_array($page),404); return view('legal', compact('page','slug')); })->where('slug','[a-z-]+')->name('legal.show');
Route::get('/informations/{slug}', function(string $slug) { $translated=array_search($slug,config('legal-routes'),true); abort_if($translated===false,404); return redirect()->route('legal.show',['slug'=>$translated],301); });

foreach (['/contact'=>'/kontakt','/contact-professionnel'=>'/geschaeftskunden-kontakt','/devenir-client-professionnel'=>'/geschaeftskunde-werden','/expedier'=>'/versand','/compte'=>'/konto','/compte/connexion'=>'/konto/anmelden','/compte/inscription'=>'/konto/registrieren','/compte/mot-de-passe-oublie'=>'/konto/passwort-vergessen'] as $oldPath=>$newPath) { Route::redirect($oldPath,$newPath,301); }
Route::get('/signalement/{shipment:tracking_number}', fn(Shipment $shipment)=>redirect()->route('report.create',$shipment->tracking_number,301));
Route::get('/compte/reinitialiser/{token}', fn(Request $request,string $token)=>redirect()->route('password.reset',['token'=>$token,'email'=>$request->query('email')],301));
Route::get('/suivi/{shipment:tracking_number}/preuve', fn(Shipment $shipment)=>redirect()->route('tracking.proof',$shipment->tracking_number,301));
Route::get('/kontakt', fn()=>view('contact.form', ['professional'=>false,'professionalContact'=>false]))->name('contact.form');
Route::get('/geschaeftskunde-werden', fn()=>view('contact.form', ['professional'=>true,'professionalContact'=>false]))->name('contact.professional');
Route::get('/geschaeftskunden-kontakt', fn()=>view('contact.form', ['professional'=>false,'professionalContact'=>true]))->name('contact.business');
Route::post('/kontakt', function(Request $request) {
 $data=$request->validate(['type'=>'required|in:contact,professionnel,contact_professionnel','name'=>'required|string|max:150','email'=>'required|email|max:255','phone'=>'required|string|max:40','company'=>'required_if:type,professionnel,contact_professionnel|nullable|string|max:150','subject'=>'required|string|max:150','message'=>'required|string|min:10|max:3000','privacy'=>'accepted']);
 unset($data['privacy']); \App\Models\ContactRequest::create($data);
 return redirect()->route($data['type']==='professionnel' ? 'contact.professional' : ($data['type']==='contact_professionnel' ? 'contact.business' : 'contact.form'))->with('contact_success','Ihre Anfrage wurde gespeichert. Unser Team kann Sie unter den angegebenen Kontaktdaten erreichen.');
})->middleware('throttle:5,10')->name('contact.store');

Route::get('/meldung/{shipment:tracking_number}', function(Shipment $shipment) { return view('report', compact('shipment')); })->name('report.create');
Route::post('/meldung/{shipment:tracking_number}', function(Request $request, Shipment $shipment) {
 $data=$request->validate(['email'=>'required|email|max:255','message'=>'required|string|min:10|max:2000']);
 $shipment->reports()->create($data);
 return redirect()->route('tracking',['sendungsnummer'=>$shipment->tracking_number])->with('report_success','Ihre Meldung wurde gespeichert. Unser Team kann Sie unter der angegebenen Adresse kontaktieren.');
})->middleware('throttle:5,10')->name('report.store');

Route::middleware(\App\Http\Middleware\EnsureCustomer::class)->prefix('versand')->group(function() {
 Route::get('/',fn()=>view('shipping.form',['rates'=>\App\Models\ShippingRate::where('active',true)->orderBy('price_cents')->get()]))->name('shipping.form');
 Route::post('/angebot', function(Request $request, \App\Services\ShippingRateCalculator $calculator) {
  $data=$request->validate(['sender_name'=>'required|string|max:150','sender_email'=>'required|email|max:255','sender_phone'=>'required|string|max:40','sender_address'=>'required|string|max:255','sender_postal_code'=>'required|string|max:20','sender_city'=>'required|string|max:100','sender_country'=>'required|string|size:2|regex:/^[A-Za-z]{2}$/','recipient_name'=>'required|string|max:150','recipient_email'=>'required|email|max:255','recipient_phone'=>'required|string|max:40','recipient_address'=>'required|string|max:255','recipient_postal_code'=>'required|string|min:2|max:20|regex:/^[\pL\pN][\pL\pN\s-]*$/u','recipient_city'=>'required|string|max:100','recipient_country'=>'required|string|size:2|regex:/^[A-Za-z]{2}$/','contents'=>'required|string|max:255','weight_kg'=>'required|numeric|between:0.01,999999.99|decimal:0,2','length_cm'=>'required|numeric|between:0.01,999999.99|decimal:0,2','width_cm'=>'required|numeric|between:0.01,999999.99|decimal:0,2','height_cm'=>'required|numeric|between:0.01,999999.99|decimal:0,2','notes'=>'required|string|max:1000']);
  $data['sender_country']=strtoupper($data['sender_country']);$data['recipient_country']=strtoupper($data['recipient_country']);$rate=$calculator->find($data);
  if(!$rate) return back()->withInput()->withErrors(['rate'=>'Für dieses Land, Gewicht und diese Abmessungen ist kein Tarif verfügbar.']);
  $request->session()->put('shipping_quote',['user_id'=>$request->user()->id,'data'=>$data,'rate_id'=>$rate->id,'price_cents'=>$rate->price_cents,'tax_type'=>$rate->tax_type,'token'=>(string)\Illuminate\Support\Str::uuid(),'expires'=>now()->addMinutes(30)->timestamp]);
  return redirect()->route('shipping.review');
 })->middleware('throttle:15,10')->name('shipping.quote');
 Route::get('/zusammenfassung', function(Request $request) {
  $quote=$request->session()->get('shipping_quote');if(!$quote || $quote['user_id']!==$request->user()->id || $quote['expires']<=now()->timestamp) return redirect()->route('shipping.form')->withErrors(['rate'=>'Ihr Angebot ist abgelaufen. Bitte beginnen Sie erneut.']);
  return view('shipping.review',compact('quote'));
 })->name('shipping.review');
 Route::post('/bestaetigen', function(Request $request, \App\Services\ShippingRateCalculator $calculator) {
  $quote=$request->session()->get('shipping_quote');if(!$quote || $quote['user_id']!==$request->user()->id || $quote['expires']<=now()->timestamp) return redirect()->route('shipping.form')->withErrors(['rate'=>'Ihr Angebot ist abgelaufen. Bitte beginnen Sie erneut.']);
  foreach(['sender_phone','recipient_email','recipient_phone','notes'] as $field) { if(empty(trim((string)($quote['data'][$field] ?? '')))) { $request->session()->forget('shipping_quote'); return redirect()->route('shipping.form')->withInput($quote['data'])->withErrors([$field=>'Dieses Feld ist erforderlich. Bitte vervollständigen Sie Ihre Anfrage.']); } }
  $order=\Illuminate\Support\Facades\DB::transaction(function() use($calculator,$quote,$request) {
   $rate=$calculator->find($quote['data'],true);
   if(!$rate || $rate->id!==$quote['rate_id'] || $rate->price_cents!==$quote['price_cents'] || $rate->tax_type!==$quote['tax_type']) return null;
   return \App\Models\ShippingRequest::firstOrCreate(['quote_token'=>$quote['token'],'user_id'=>$request->user()->id],$quote['data']+['reference'=>'EXP-'.strtoupper(bin2hex(random_bytes(8))),'rate_id'=>$rate->id,'price_cents'=>$rate->price_cents,'tax_type'=>$rate->tax_type,'rate_name'=>$rate->name,'status'=>'nouvelle']);
  });
  if(!$order) { $request->session()->forget('shipping_quote'); return redirect()->route('shipping.form')->withInput($quote['data'])->withErrors(['rate'=>'Der Tarif hat sich geändert oder ist nicht mehr verfügbar. Bitte berechnen Sie den Preis erneut.']); }
  $request->session()->forget('shipping_quote');return redirect()->route('shipping.confirmation')->with('shipping_reference',$order->reference);
 })->middleware('throttle:5,10')->name('shipping.confirm');
 Route::get('/anfragen/{shippingRequest}/dokument', function(Request $request, \App\Models\ShippingRequest $shippingRequest) { abort_unless($shippingRequest->user_id === $request->user()->id,403); return response()->view('shipping.document',['order'=>$shippingRequest])->header('Cache-Control','private, no-store'); })->name('shipping.document');
 Route::get('/bestaetigung', function(Request $request) { $reference=$request->session()->get('shipping_reference'); if(!$reference) return redirect()->route('shipping.form'); return view('shipping.confirmation',compact('reference')); })->name('shipping.confirmation');
});

Route::get('/konto/registrieren', fn() => view('account.register'))->name('account.register');
Route::post('/konto/registrieren', function(Request $request) {
 $data=$request->validate(['name'=>'required|string|max:100','email'=>'required|email|max:255|unique:users,email','password'=>'required|string|min:12|confirmed']);
 $user=User::create($data); auth()->login($user); $request->session()->regenerate(); try { $user->sendEmailVerificationNotification(); } catch (\Throwable $e) { report($e); } return redirect()->route($request->session()->pull('customer.shipping_intended') ? 'shipping.form' : 'account.index')->with('notice','Ihr Konto wurde erstellt. Bitte bestätigen Sie Ihre E-Mail-Adresse. Falls die Nachricht nicht ankommt, fordern Sie einen neuen Link an.');
})->middleware('throttle:5,1');
Route::get('/konto/anmelden', fn() => view('account.login'))->name('account.login');
Route::post('/konto/anmelden', function(Request $request) {
 $credentials=$request->validate(['email'=>'required|email','password'=>'required|string']);
 if(auth()->attempt($credentials+['is_admin'=>false,'role'=>'customer','is_active'=>true])) { $request->session()->regenerate(); return redirect()->route($request->session()->pull('customer.shipping_intended') ? 'shipping.form' : 'account.index'); }
 return back()->withErrors(['email'=>'Ungültige Anmeldedaten.'])->onlyInput('email');
})->middleware('throttle:5,1');
Route::get('/konto/passwort-vergessen', fn()=>view('account.forgot-password'))->name('password.request');
Route::post('/konto/passwort-vergessen', function(Request $request) {
 $data=$request->validate(['email'=>'required|email|max:255']);
 if (User::where('email',$data['email'])->where('role','customer')->where('is_admin',false)->exists()) { try { \Illuminate\Support\Facades\Password::sendResetLink($data); } catch(\Throwable $e) { report($e); } }
 return back()->with('notice','Wenn ein Kundenkonto mit dieser Adresse besteht, wird ein Link zum Zurücksetzen des Passworts gesendet.');
})->middleware('throttle:5,10')->name('password.email');
Route::get('/konto/passwort-zuruecksetzen/{token}', fn(Request $request,string $token)=>view('account.reset-password',['token'=>$token,'email'=>$request->query('email')]))->name('password.reset');
Route::post('/konto/passwort-zuruecksetzen', function(Request $request) {
 $data=$request->validate(['token'=>'required|string','email'=>'required|email','password'=>'required|string|min:12|confirmed']);
 if(!User::where('email',$data['email'])->where('role','customer')->where('is_admin',false)->exists()) return back()->withErrors(['email'=>'Der Link ist ungültig oder abgelaufen.']);
 $result=\Illuminate\Support\Facades\Password::reset($data, function(User $user,string $password){$user->forceFill(['password'=>$password,'remember_token'=>\Illuminate\Support\Str::random(60)])->save();event(new \Illuminate\Auth\Events\PasswordReset($user));});
 if($result===\Illuminate\Support\Facades\Password::PASSWORD_RESET) return redirect()->route('account.login')->with('notice','Ihr Passwort wurde zurückgesetzt.');
 return back()->withErrors(['email'=>'Der Link ist ungültig oder abgelaufen.']);
})->middleware('throttle:5,10')->name('password.update');
Route::get('/konto/verifizieren/{id}/{hash}', function(\Illuminate\Foundation\Auth\EmailVerificationRequest $request) { $request->fulfill(); return redirect()->route('account.index')->with('notice','Ihre E-Mail-Adresse wurde bestätigt.'); })->middleware(['auth','signed','throttle:6,1'])->name('verification.verify');
Route::post('/konto/verifizieren/renvoyer', function(Request $request) { if(!auth()->check()) return redirect()->route('account.login'); if(!$request->user()->hasVerifiedEmail()) { try{$request->user()->sendEmailVerificationNotification();}catch(\Throwable $e){report($e);return back()->withErrors(['email'=>'Der Versand konnte nicht bestätigt werden. Bitte überprüfen Sie die E-Mail-Konfiguration.']);} } return back()->with('notice','Falls erforderlich, wurde eine Bestätigungsnachricht angefordert.'); })->middleware('throttle:3,10')->name('verification.send');
Route::get('/konto', function(Request $request) { if(!auth()->check()) return redirect()->route('account.login'); $user=$request->user(); $shippingRequests=($user->role==='customer' && !$user->is_admin) ? \App\Models\ShippingRequest::where('user_id',$user->id)->with('shipment')->latest()->get() : collect(); $shipments=($user->role==='customer' && !$user->is_admin && $user->hasVerifiedEmail()) ? Shipment::where('recipient_email',$user->email)->latest()->get() : collect(); return view('account.index',compact('shipments','shippingRequests')); })->name('account.index');
Route::post('/konto/abmelden', function(Request $request) { auth()->logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return redirect('/'); })->name('account.logout');

Route::get('/admin/login', fn() => view('admin.login'))->name('login');
Route::post('/admin/login', function(Request $request) {
 $credentials = $request->validate(['email'=>'required|email','password'=>'required|string']);
 if (auth()->attempt($credentials + ['is_admin'=>true,'is_active'=>true])) { $request->session()->regenerate(); return redirect()->intended(route('admin.index')); }
 return back()->withErrors(['email'=>'Identifiants incorrects.'])->onlyInput('email');
})->middleware('throttle:5,1');
Route::get('/equipe/connexion', fn()=>view('employee.login'))->name('employee.login');
Route::post('/equipe/connexion', function(Request $request) {
 $data=$request->validate(['email'=>'required|email','password'=>'required|string']);
 if(auth()->attempt($data+['role'=>'employee','is_admin'=>false,'is_active'=>true])){$request->session()->regenerate();return redirect()->route('employee.index');}
 return back()->withErrors(['email'=>'Identifiants incorrects.'])->onlyInput('email');
})->middleware('throttle:5,1');
Route::middleware(['auth',\App\Http\Middleware\EnsureEmployee::class])->prefix('equipe')->group(function() {
 Route::get('/',fn()=>view('employee.index',['shipments'=>Shipment::latest()->limit(100)->get()]))->name('employee.index');
 Route::post('/colis/{shipment}/etape',function(Request $request,Shipment $shipment){
  $data=$request->validate(['status'=>'required|in:En préparation,Pris en charge,En transit,Tentative échouée','description'=>'nullable|string|max:255']);
  \Illuminate\Support\Facades\DB::transaction(function() use($shipment,$data,$request){$current=Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();\App\Services\DeliveryStatus::ensureAllowed($current->status,$data['status']);$current->update(['status'=>$data['status'],'route_geometry'=>null,'simulation_started_at'=>null,'simulation_duration_seconds'=>null,'estimated_arrival_at'=>null]);$current->events()->create(['status'=>$data['status'],'description'=>($data['description'] ?? null) ?: 'Statut mis à jour par un employé.','actor_id'=>$request->user()->id,'occurred_at'=>now()]);});
  app(\App\Services\StatusNotificationSender::class)->send($shipment->fresh(),$data['status']);return back()->with('success','Étape enregistrée.');
 })->name('employee.event');
 Route::post('/deconnexion',function(Request $request){auth()->logout();$request->session()->invalidate();$request->session()->regenerateToken();return redirect()->route('employee.login');})->name('employee.logout');
});

Route::get('/livreur/connexion', fn()=>view('driver.login'))->name('driver.login');
Route::post('/livreur/connexion', function(Request $request) {
 $data=$request->validate(['email'=>'required|email','password'=>'required|string']);
 if (auth()->attempt($data+['role'=>'driver','is_admin'=>false,'is_active'=>true])) { $request->session()->regenerate(); return redirect()->route('driver.index'); }
 return back()->withErrors(['email'=>'Identifiants incorrects.'])->onlyInput('email');
})->middleware('throttle:5,1');
Route::middleware(['auth',\App\Http\Middleware\EnsureDriver::class])->prefix('livreur')->group(function() {
 Route::get('/',fn(Request $request)=>view('driver.index',['shipments'=>Shipment::where('driver_id',$request->user()->id)->orderByDesc('created_at')->get()]))->name('driver.index');
 Route::post('/colis/{shipment}/etape', function(Request $request, Shipment $shipment) {
  abort_unless($shipment->driver_id === $request->user()->id,403);
  $data=$request->validate(['status'=>'required|in:Pris en charge,En transit,En cours de livraison,Tentative échouée','description'=>'nullable|string|max:255']);
  \Illuminate\Support\Facades\DB::transaction(function() use($shipment,$data,$request){$current=Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();abort_unless($current->driver_id === $request->user()->id,403);\App\Services\DeliveryStatus::ensureAllowed($current->status,$data['status']);$current->update(['status'=>$data['status'],'route_geometry'=>null,'simulation_started_at'=>null,'simulation_duration_seconds'=>null,'estimated_arrival_at'=>null]);$current->events()->create(['status'=>$data['status'],'description'=>($data['description'] ?? null) ?: 'Statut mis à jour par le livreur.','actor_id'=>$request->user()->id,'occurred_at'=>now()]);});
  app(\App\Services\StatusNotificationSender::class)->send($shipment->fresh(),$data['status']);
  return back()->with('success','Étape enregistrée.');
 })->name('driver.event');
 Route::post('/colis/{shipment}/livraison', function(Request $request, Shipment $shipment) {
  abort_unless($shipment->driver_id === $request->user()->id,403);
  $data=$request->validate(['recipient_name'=>'required|string|max:150','confirmation_code'=>'required|digits:6','note'=>'nullable|string|max:500']);
  $limit='delivery-confirmation:'.$request->user()->id.':'.$shipment->id;
  if(\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($limit,5)) return back()->withErrors(['confirmation_code'=>'Trop de tentatives. Réessayez plus tard.']);
  if(!$shipment->delivery_code_hash || !Hash::check($data['confirmation_code'],$shipment->delivery_code_hash)){\Illuminate\Support\Facades\RateLimiter::hit($limit,600);return back()->withErrors(['confirmation_code'=>'Code de livraison incorrect ou non configuré.']);}
  \Illuminate\Support\Facades\RateLimiter::clear($limit);
  \Illuminate\Support\Facades\DB::transaction(function() use($shipment,$data,$request){$current=Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();abort_unless($current->driver_id === $request->user()->id,403);abort_if(\App\Models\DeliveryProof::where('shipment_id',$current->id)->exists(),422);if(!$current->delivery_code_hash || !Hash::check($data['confirmation_code'],$current->delivery_code_hash)) throw \Illuminate\Validation\ValidationException::withMessages(['confirmation_code'=>'Le code de livraison a changé.']);\App\Services\DeliveryStatus::ensureAllowed($current->status,'Livré');$now=now();\App\Models\DeliveryProof::create(['shipment_id'=>$current->id,'driver_id'=>$request->user()->id,'recipient_name'=>$data['recipient_name'],'note'=>$data['note']??null,'verification_method'=>'code','delivered_at'=>$now]);$current->update(['status'=>'Livré','delivery_code_hash'=>null,'delivery_code_encrypted'=>null,'route_geometry'=>null,'simulation_started_at'=>null,'simulation_duration_seconds'=>null,'estimated_arrival_at'=>null]);$current->events()->create(['status'=>'Livré','description'=>'Livraison enregistrée par le livreur.','actor_id'=>$request->user()->id,'occurred_at'=>$now]);});
  app(\App\Services\DeliveryProofSender::class)->send($shipment->fresh());
  return back()->with('success','Livraison enregistrée.');
 })->name('driver.deliver');
 Route::post('/deconnexion',function(Request $request){auth()->logout();$request->session()->invalidate();$request->session()->regenerateToken();return redirect()->route('driver.login');})->name('driver.logout');
});

Route::middleware('auth')->prefix('admin')->group(function() {
 Route::middleware(\App\Http\Middleware\EnsureAdmin::class)->group(function() {
  Route::post('/expeditions/{shippingRequest}/paiement', function(Request $request, \App\Models\ShippingRequest $shippingRequest) {
   $updated=\App\Models\ShippingRequest::whereKey($shippingRequest->id)->whereNotNull('shipment_id')->whereNull('paid_at')->update(['paid_at'=>now(),'paid_recorded_by'=>$request->user()->id]);
   return $updated ? back()->with('success','Paiement enregistré.') : back()->withErrors(['shipping'=>'Le colis doit être créé et le paiement ne doit pas déjà être enregistré.']);
  })->name('admin.shipping.paid');
  Route::post('/expeditions/{shippingRequest}/reception', function(Request $request, \App\Models\ShippingRequest $shippingRequest) {
   \Illuminate\Support\Facades\DB::transaction(function() use($request,$shippingRequest) { $order=\App\Models\ShippingRequest::whereKey($shippingRequest->id)->lockForUpdate()->firstOrFail(); if(!$order->shipment_id) throw \Illuminate\Validation\ValidationException::withMessages(['shipping'=>'Créez le colis avant de confirmer sa réception.']); $shipment=Shipment::whereKey($order->shipment_id)->lockForUpdate()->firstOrFail(); if($shipment->origin !== 'Lindenallee 26, 17213 Malchow, Allemagne') throw \Illuminate\Validation\ValidationException::withMessages(['shipping'=>'Le départ de ce colis ne correspond pas au dépôt de Malchow.']); \App\Services\DeliveryStatus::ensureAllowed($shipment->status,'Pris en charge'); $shipment->update(['status'=>'Pris en charge']); $shipment->events()->create(['status'=>'Pris en charge','description'=>'Colis réceptionné au dépôt de Malchow.','actor_id'=>$request->user()->id,'occurred_at'=>now()]); });
   return back()->with('success','Réception au dépôt enregistrée.');
  })->name('admin.shipping.receive');
  Route::get('/contacts', fn()=>view('admin.contacts',['contacts'=>\App\Models\ContactRequest::latest()->paginate(30)]))->name('admin.contacts');
  Route::post('/contacts/{contact}/statut', function(Request $request, \App\Models\ContactRequest $contact) { $data=$request->validate(['status'=>'required|in:nouveau,en_cours,traite']); $contact->update($data); return back()->with('success','Statut mis à jour.'); })->name('admin.contacts.status');
  Route::get('/', fn() => view('admin.index', ['shipments'=>Shipment::with('notificationLogs','deliveryProofNotifications')->withExists('deliveryProof')->when(request('q'), fn($query,$q)=>$query->where('tracking_number','like','%'.str_replace(['%','_'],'',$q).'%'))->when(request('status'), fn($query,$status)=>$query->where('status',$status))->latest()->get(), 'reports'=>\App\Models\DeliveryReport::whereHas('shipment')->with('shipment')->latest()->get(), 'deliveryRequests'=>\App\Models\DeliveryRequest::whereHas('shipment')->with('shipment')->latest()->get(), 'drivers'=>User::where('role','driver')->where('is_admin',false)->where('is_active',true)->orderBy('name')->get(), 'staff'=>User::whereIn('role',['driver','employee'])->where('is_admin',false)->orderBy('name')->get()]))->name('admin.index');
  Route::get('/corbeille', fn()=>view('admin.shipment-trash',['shipments'=>Shipment::onlyTrashed()->latest('deleted_at')->paginate(30)]))->name('admin.shipments.trash');
  Route::delete('/shipments/{shipment}', function(Shipment $shipment) { $shipment->delete(); return redirect()->route('admin.index')->with('success','Colis placé dans la corbeille. Son suivi n’est plus accessible.'); })->name('admin.shipments.delete');
  Route::post('/corbeille/{id}/restaurer', function(string $id) { $shipment=Shipment::onlyTrashed()->findOrFail($id); $shipment->restore(); return redirect()->route('admin.shipments.trash')->with('success','Colis restauré avec son numéro et son historique.'); })->whereNumber('id')->name('admin.shipments.restore');
  Route::get('/expeditions', function() { return view('admin.shipping',['requests'=>\App\Models\ShippingRequest::with('shipment')->latest()->get(),'rates'=>\App\Models\ShippingRate::orderBy('destination_country')->orderBy('price_cents')->get()]); })->name('admin.shipping');
  Route::post('/tarifs', function(Request $request) {
   $data=$request->validate(['name'=>'required|string|max:100','origin_country'=>'required|string|size:2|regex:/^[A-Za-z]{2}$/','destination_country'=>'required|string|size:2|regex:/^[A-Za-z]{2}$/','min_weight_kg'=>'required|numeric|between:0.01,999999.99|decimal:0,2','max_weight_kg'=>'required|numeric|gte:min_weight_kg|between:0.01,999999.99|decimal:0,2','max_length_cm'=>'required|numeric|between:0.01,999999.99|decimal:0,2','max_width_cm'=>'required|numeric|between:0.01,999999.99|decimal:0,2','max_height_cm'=>'required|numeric|between:0.01,999999.99|decimal:0,2','price_eur'=>'required|numeric|between:0.01,999999.99|decimal:0,2','tax_type'=>'required|in:HT,TTC']);
   $data['origin_country']=strtoupper($data['origin_country']);$data['destination_country']=strtoupper($data['destination_country']);$data['price_cents']=(int)round($data['price_eur']*100);unset($data['price_eur']);$data['active']=true;\App\Models\ShippingRate::create($data);
   return back()->with('success','Tarif ajouté.');
  })->name('admin.rates.store');
  Route::post('/tarifs/{rate}', function(Request $request, \App\Models\ShippingRate $rate) {
   $data=$request->validate(['name'=>'required|string|max:100','origin_country'=>'required|string|size:2|regex:/^[A-Za-z]{2}$/','destination_country'=>'required|string|size:2|regex:/^[A-Za-z]{2}$/','min_weight_kg'=>'required|numeric|between:0.01,999999.99|decimal:0,2','max_weight_kg'=>'required|numeric|gte:min_weight_kg|between:0.01,999999.99|decimal:0,2','max_length_cm'=>'required|numeric|between:0.01,999999.99|decimal:0,2','max_width_cm'=>'required|numeric|between:0.01,999999.99|decimal:0,2','max_height_cm'=>'required|numeric|between:0.01,999999.99|decimal:0,2','price_eur'=>'required|numeric|between:0.01,999999.99|decimal:0,2','tax_type'=>'required|in:HT,TTC']);
   $data['origin_country']=strtoupper($data['origin_country']);$data['destination_country']=strtoupper($data['destination_country']);$data['price_cents']=(int)round($data['price_eur']*100);unset($data['price_eur']);$rate->update($data);return back()->with('success','Tarif mis à jour.');
  })->name('admin.rates.update');
  Route::post('/tarifs/{rate}/activation', function(Request $request, \App\Models\ShippingRate $rate) {
   $data=$request->validate(['active'=>'required|boolean']);$rate->update(['active'=>$data['active']]);return back()->with('success','Disponibilité du tarif modifiée.');
  })->name('admin.rates.activation');
  Route::post('/expeditions/{shippingRequest}/statut',function(Request $request, \App\Models\ShippingRequest $shippingRequest){
   $data=$request->validate(['status'=>'required|in:nouvelle,en_cours,refusee']);$updated=\App\Models\ShippingRequest::whereKey($shippingRequest->id)->whereNull('shipment_id')->update($data);if(!$updated) return back()->withErrors(['status'=>'Cette demande a déjà été transformée en colis.']);return back()->with('success','Demande mise à jour.');
  })->name('admin.shipping.status');
  Route::post('/expeditions/{shippingRequest}/creer-colis',function(Request $request, \App\Models\ShippingRequest $shippingRequest){
   $data=$request->validate(['origin_mode'=>'required|in:malchow,sender']);
   $result=\Illuminate\Support\Facades\DB::transaction(function() use($shippingRequest,$request,$data){$order=\App\Models\ShippingRequest::whereKey($shippingRequest->id)->lockForUpdate()->firstOrFail();if($order->shipment_id || $order->status==='refusee') return false;
    $sender=$order->sender_name.', '.$order->sender_address.', '.$order->sender_postal_code.' '.$order->sender_city.', '.$order->sender_country;
    $receiver=$order->recipient_name.', '.$order->recipient_address.', '.$order->recipient_postal_code.' '.$order->recipient_city.', '.$order->recipient_country;
    $shipment=Shipment::create(['tracking_number'=>'KS-'.strtoupper(bin2hex(random_bytes(8))),'parcel_name'=>$order->contents,'carrier'=>'ArkonaGo','origin'=>$data['origin_mode']==='sender' ? $sender : 'Lindenallee 26, 17213 Malchow, Allemagne','destination'=>$receiver,'recipient_email'=>$order->recipient_email,'postal_code_hash'=>Hash::make(strtoupper(preg_replace('/[\s-]+/u','',trim($order->recipient_postal_code)))),'status'=>'En préparation','delivery_min_days'=>1,'delivery_max_days'=>3,'simulated'=>true]);
    $shipment->events()->create(['status'=>'En préparation','description'=>'Colis créé à partir de la demande d’expédition.','actor_id'=>$request->user()->id,'occurred_at'=>now()]);$order->update(['shipment_id'=>$shipment->id,'status'=>'colis_cree']);return true;});
   return $result ? back()->with('success','Colis créé. Vérifiez les détails avant la prise en charge.') : back()->withErrors(['shipping'=>'Cette demande est refusée ou déjà transformée en colis.']);
  })->name('admin.shipping.convert');
  Route::get('/diagnostic', function() {
   try { \Illuminate\Support\Facades\DB::select('select 1'); $databaseOk=true; } catch (\Throwable $e) { $databaseOk=false; }
   $smtpLocal=config('mail.default')==='smtp' && in_array(config('mail.mailers.smtp.host'),['127.0.0.1','localhost'],true);
   return view('admin.diagnostic',['databaseOk'=>$databaseOk,'smtpLocal'=>$smtpLocal,'mailer'=>config('mail.default'),'lastErrors'=>$databaseOk ? \App\Models\NotificationLog::whereIn('status',['unknown','unconfigured'])->latest()->limit(10)->get() : collect()]);
  })->name('admin.diagnostic');
  Route::get('/shipments/{shipment}/document', fn(Shipment $shipment) => view('admin.shipment-document', compact('shipment')))->name('admin.shipments.document');
  Route::post('/staff/{staff}/activation', function(Request $request, User $staff) {
   abort_unless(!$staff->is_admin && in_array($staff->role,['driver','employee'],true),404);
   $data=$request->validate(['is_active'=>'required|boolean']);$staff->forceFill(['is_active'=>(bool)$data['is_active']])->save();
   return back()->with('success','État du compte de l’équipe mis à jour.');
  })->name('admin.staff.activation');
  Route::post('/staff', function(Request $request) {
   $data=$request->validate(['name'=>'required|string|max:100','email'=>'required|email|max:255|unique:users,email','password'=>'required|string|min:12|confirmed','role'=>'required|in:driver,employee']);
   $user=new User(['name'=>$data['name'],'email'=>$data['email'],'password'=>$data['password']]);$user->role=$data['role'];$user->is_admin=false;$user->save();
   return back()->with('success','Compte de l’équipe créé.');
  })->name('admin.staff.store');
  Route::post('/demandes/{deliveryRequest}', function(Request $request, \App\Models\DeliveryRequest $deliveryRequest) {
   $data=$request->validate(['status'=>'required|in:nouveau,en_cours,accepte,refuse']); $deliveryRequest->update($data);
   return back()->with('success','Demande mise à jour.');
  })->name('admin.requests.update');
  Route::post('/shipments/{shipment}/notifications', function(Request $request, Shipment $shipment) {
   $data=$request->validate(['recipient_email'=>'nullable|email|max:255','status_notifications'=>'nullable|boolean']);
   if($request->boolean('status_notifications') && empty($data['recipient_email'])) return back()->withErrors(['recipient_email'=>'Une adresse e-mail est nécessaire pour activer les notifications.']);
   $shipment->update(['recipient_email'=>$data['recipient_email']??null,'status_notifications'=>$request->boolean('status_notifications')]);
   return back()->with('success','Préférences de notification enregistrées.');
  })->name('admin.notifications');
  Route::get('/shipments/{shipment}/label', function(Shipment $shipment) {
   $barcode=(new \Picqer\Barcode\Types\TypeCode128())->getBarcode($shipment->tracking_number);
   $renderer=new \Picqer\Barcode\Renderers\SvgRenderer();$renderer->setSvgType($renderer::TYPE_SVG_INLINE);
   $svg=$renderer->render($barcode,450,80);
   return view('admin.shipment-label',compact('shipment','svg'));
  })->name('admin.label');
  Route::post('/reports/{report}', function(Request $request, \App\Models\DeliveryReport $report) {
   $data=$request->validate(['status'=>'required|in:nouveau,en_cours,traite']);
   $report->update($data);
   return redirect()->route('admin.index')->with('success','Statut du signalement mis à jour.');
  })->name('admin.reports.update');
  Route::post('/geocode', function (Request $request) {
   $data = $request->validate(['address' => 'required|string|min:5|max:255']);
   $key = config('services.geoapify.key');
   if (!$key) return response()->json(['message' => 'La recherche d’adresse nécessite une clé Geoapify. Vous pouvez placer la destination manuellement sur la carte.'], 503);
   try {
    $response = \Illuminate\Support\Facades\Http::timeout(8)->get('https://api.geoapify.com/v1/geocode/search', ['text'=>$data['address'], 'format'=>'json', 'limit'=>5, 'apiKey'=>$key]);
    if (!$response->successful()) return response()->json(['message'=>'La recherche est momentanément indisponible.'], 502);
    $results = collect($response->json('results', []))->filter(fn($r) => isset($r['lat'], $r['lon'], $r['formatted']))->map(fn($r) => ['label'=>$r['formatted'], 'lat'=>$r['lat'], 'lng'=>$r['lon']])->values();
    return response()->json(['results'=>$results]);
   } catch (\Illuminate\Http\Client\ConnectionException $e) { return response()->json(['message'=>'La recherche est momentanément indisponible.'], 502); }
  })->middleware('throttle:20,1')->name('admin.geocode');
  Route::post('/route-preview', function(Request $request, \App\Services\RoutePreview $calculator) {
   $data=$request->validate(['destination'=>'required|string|min:5|max:255','destination_latitude'=>'nullable|numeric|between:-90,90|required_with:destination_longitude','destination_longitude'=>'nullable|numeric|between:-180,180|required_with:destination_latitude']);
   $route=$calculator->calculate($data['destination'],isset($data['destination_latitude'])?(float)$data['destination_latitude']:null,isset($data['destination_longitude'])?(float)$data['destination_longitude']:null);
   $token=(string)\Illuminate\Support\Str::uuid();$request->session()->put('admin_route_preview',['token'=>$token,'destination'=>$data['destination'],'route'=>$route,'expires'=>now()->addMinutes(30)->timestamp]);
   return response()->json(['token'=>$token,'points'=>$route['points'],'seconds'=>$route['seconds'],'latitude'=>$route['latitude'],'longitude'=>$route['longitude']])->header('Cache-Control','private, no-store');
  })->middleware('throttle:20,1')->name('admin.route-preview');
  Route::post('/shipments', function(Request $request, \App\Services\DispatchEmailSender $sender) {
   $data=$request->validate(['parcel_name'=>'required|string|max:150','recipient_email'=>'nullable|email|max:255|required_if:send_email,1','send_email'=>'nullable|boolean','postal_code'=>'nullable|string|min:2|max:20|regex:/^[\pL\pN][\pL\pN\s-]*$/u','pickup_date'=>'nullable|date','delivery_min_days'=>'required|integer|min:1|max:365','delivery_max_days'=>'required|integer|gte:delivery_min_days|max:365','tracking_number'=>'nullable|string|max:80|regex:/^[A-Za-z0-9-]+$/|unique:shipments,tracking_number','carrier'=>'required|string|max:100','destination'=>'required|string|max:255','estimated_delivery'=>'nullable|date','route_token'=>'required|uuid','delivery_minutes'=>'required|integer|min:1|max:525600']);
   $preview=$request->session()->get('admin_route_preview');
   if(!$preview || !hash_equals((string)$preview['token'],$data['route_token']) || $preview['expires']<=now()->timestamp || $preview['destination']!==$data['destination']) return back()->withInput()->withErrors(['route'=>'Calculez à nouveau l’itinéraire pour cette adresse avant de créer le trajet.']);
   $route=$preview['route'];$shouldSend=$request->boolean('send_email');$now=now();$duration=(int)$data['delivery_minutes']*60;
   if(!empty($data['postal_code'])) $data['postal_code_hash']=Hash::make(strtoupper(preg_replace('/[\s-]+/u','',trim($data['postal_code']))));
   unset($data['postal_code'],$data['route_token'],$data['delivery_minutes'],$data['send_email']);
   $data['creation_token']=$preview['token'];$data['origin']='Lindenallee 26, 17213 Malchow, Allemagne';$data['tracking_number']=!empty($data['tracking_number'])?strtoupper(trim($data['tracking_number'])):'KS-'.strtoupper(bin2hex(random_bytes(8)));$data['simulated']=true;
   $data += ['latitude'=>$route['points'][0][0],'longitude'=>$route['points'][0][1],'destination_latitude'=>$route['latitude'],'destination_longitude'=>$route['longitude'],'destination_approximate'=>false,'route_geometry'=>$route['points'],'simulation_started_at'=>$now,'simulation_duration_seconds'=>$duration,'estimated_arrival_at'=>$now->copy()->addSeconds($duration),'status'=>'En cours de livraison','dispatch_email_status'=>'not_sent'];
   try { $shipment=\Illuminate\Support\Facades\DB::transaction(function() use($data,$request,$now){$shipment=Shipment::create($data);$shipment->events()->create(['status'=>'En cours de livraison','description'=>'L’estimation de tournée a été démarrée.','actor_id'=>$request->user()->id,'occurred_at'=>$now]);return $shipment;}); }
   catch(\Illuminate\Database\UniqueConstraintViolationException $e){return back()->withInput()->withErrors(['route'=>'Ce trajet a déjà été créé ou ce numéro de suivi est déjà utilisé. Vérifiez la liste des colis.']);}
   $request->session()->forget('admin_route_preview');
   if(!$shouldSend) return redirect()->route('admin.index')->with('success','Colis créé et trajet démarré. Aucun e-mail demandé.');
   $result=$sender->send($shipment);return $result==='accepted' ? redirect()->route('admin.index')->with('success','Colis créé, trajet démarré et e-mail accepté par le serveur.') : redirect()->route('admin.index')->withErrors(['dispatch'=>'Colis créé et trajet démarré, mais l’envoi de l’e-mail n’est pas confirmé. Vérifiez le statut avant de réessayer.']);
  })->name('admin.store');
  Route::post('/shipments/{shipment}/delivery-code', function(Shipment $shipment) {
   $code=str_pad((string)random_int(0,999999),6,'0',STR_PAD_LEFT);
   $saved=\Illuminate\Support\Facades\DB::transaction(function() use($shipment,$code) { $current=Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail(); if($current->status==='Livré') return false; $current->update(['delivery_code_hash'=>Hash::make($code),'delivery_code_encrypted'=>$code]); return true; });
   if(!$saved) return back()->withErrors(['delivery_code'=>'Ce colis est déjà livré.']);
   return back()->with('delivery_code',['tracking'=>$shipment->tracking_number,'code'=>$code]);
  })->name('admin.delivery-code');
  Route::post('/shipments/{shipment}/delivery-code/afficher', function(Shipment $shipment) {
   if($shipment->status==='Livré' || !$shipment->delivery_code_hash || !$shipment->getRawOriginal('delivery_code_encrypted')) return back()->withErrors(['delivery_code'=>'Aucun code consultable. Si nécessaire, générez un nouveau code.']);
   try { $code=$shipment->delivery_code_encrypted; } catch (\Illuminate\Contracts\Encryption\DecryptException $e) { return back()->withErrors(['delivery_code'=>'Code indisponible. Générez un nouveau code.']); }
   return back()->with('delivery_code',['tracking'=>$shipment->tracking_number,'code'=>$code]);
  })->name('admin.delivery-code.show');
  Route::post('/shipments/{shipment}/assign', function(Request $request, Shipment $shipment) {
   $data=$request->validate(['driver_id'=>'nullable|integer|exists:users,id']);
   $driver=empty($data['driver_id']) ? null : User::where('id',$data['driver_id'])->where('role','driver')->where('is_admin',false)->where('is_active',true)->firstOrFail();
   $shipment->update(['driver_id'=>$driver?->id]);
   return back()->with('success','Attribution du colis mise à jour.');
  })->name('admin.assign');
  Route::get('/shipments/{shipment}/proof', function(Shipment $shipment) {
   $proof=\App\Models\DeliveryProof::where('shipment_id',$shipment->id)->firstOrFail();
   $driver=User::find($proof->driver_id);
   return view('admin.delivery-proof',compact('shipment','proof','driver'));
  })->name('admin.proof');
  Route::post('/shipments/{shipment}/postal-code', function(Request $request, Shipment $shipment) {
   $data=$request->validate(['postal_code'=>'required|string|min:2|max:20|regex:/^[\pL\pN][\pL\pN\s-]*$/u']);
   $shipment->update(['postal_code_hash'=>Hash::make(strtoupper(preg_replace('/[\s-]+/u','',trim($data['postal_code']))))]);
   return back()->with('success','Code postal enregistré pour valider les demandes de modification.');
  })->name('admin.postal');
  Route::post('/shipments/{shipment}/dispatch-email', function(Request $request, Shipment $shipment, \App\Services\DispatchEmailSender $sender) {
   if (!$shipment->simulation_started_at) return back()->withErrors(['dispatch'=>'Démarrez d’abord la tournée.']);
   $result=$sender->send($shipment, $request->boolean('confirm_retry'));
   if ($result==='accepted') return back()->with('success','Le message a été accepté par le serveur de messagerie.');
   return back()->withErrors(['dispatch'=>'Envoi non effectué ou résultat non confirmé. Vérifiez la configuration et l’état du message.']);
  })->name('admin.dispatch.email');
  Route::post('/shipments/{shipment}/simulation', function(Shipment $shipment) {
   $key=config('services.geoapify.key'); if(!$key) return back()->withErrors(['route'=>'Une clé Geoapify est nécessaire pour calculer le trajet.']);
   try {
    $origin=\Illuminate\Support\Facades\Http::timeout(10)->get('https://api.geoapify.com/v1/geocode/search',['text'=>$shipment->origin,'format'=>'json','limit'=>1,'apiKey'=>$key]);
    $start=$origin->json('results.0'); if(!$origin->successful() || !isset($start['lat'],$start['lon'])) return back()->withErrors(['route'=>'Adresse de départ introuvable.']);
    $lat=$shipment->destination_approximate ? null : $shipment->destination_latitude; $lng=$shipment->destination_approximate ? null : $shipment->destination_longitude;
    if($lat===null || $lng===null) { $destination=\Illuminate\Support\Facades\Http::timeout(10)->get('https://api.geoapify.com/v1/geocode/search',['text'=>$shipment->destination,'format'=>'json','limit'=>1,'apiKey'=>$key]); $end=$destination->json('results.0'); if(!$destination->successful() || !isset($end['lat'],$end['lon'])) return back()->withErrors(['route'=>'Adresse de livraison introuvable. Placez-la sur la carte.']); $lat=$end['lat'];$lng=$end['lon']; }
    $route=\Illuminate\Support\Facades\Http::timeout(15)->get('https://api.geoapify.com/v1/routing',['waypoints'=>$start['lat'].','.$start['lon'].'|'.$lat.','.$lng,'mode'=>'drive','apiKey'=>$key]);
    $feature=$route->json('features.0'); $lines=data_get($feature,'geometry.coordinates'); $seconds=data_get($feature,'properties.time');
    if(!$route->successful() || data_get($feature,'geometry.type')!=='MultiLineString' || !is_array($lines) || !is_numeric($seconds) || $seconds<=0) return back()->withErrors(['route'=>'Impossible de calculer un trajet pour ces adresses.']);
    $points=[]; foreach($lines as $line) foreach($line as $point) if(is_array($point) && count($point)>=2 && is_numeric($point[0]) && is_numeric($point[1])) $points[]=[(float)$point[1],(float)$point[0]];
    if(count($points)<2) return back()->withErrors(['route'=>'Le trajet retourné est incomplet.']);
    $shipment->update(['draft_route_geometry'=>$points,'draft_route_seconds'=>(int)ceil($seconds),'draft_destination_latitude'=>$lat,'draft_destination_longitude'=>$lng]);
    return back()->with('success','Itinéraire calculé. Vérifiez et ajustez la durée avant de démarrer la tournée.');
   } catch (\Illuminate\Http\Client\ConnectionException $e) { return back()->withErrors(['route'=>'Le service de calcul est indisponible.']); }
  })->name('admin.simulation');
  Route::post('/shipments/{shipment}/window', function(Request $request, Shipment $shipment) {
   $data=$request->validate(['pickup_date'=>'nullable|date','delivery_min_days'=>'required|integer|min:1|max:365','delivery_max_days'=>'required|integer|gte:delivery_min_days|max:365']);
   $shipment->update($data); return back()->with('success','Délai de livraison enregistré.');
  })->name('admin.window');
  Route::post('/shipments/{shipment}/start-delivery', function(Request $request, Shipment $shipment, \App\Services\DispatchEmailSender $sender) {
   $data=$request->validate(['delivery_minutes'=>'required|integer|min:1|max:525600','send_email'=>'nullable|boolean','recipient_email'=>'required_if:send_email,1|nullable|email|max:255']);
   $points=$shipment->draft_route_geometry;
   if (!is_array($points) || count($points)<2 || !$shipment->draft_route_seconds) return back()->withErrors(['route'=>'Calculez d’abord un itinéraire.']);
   $now=now(); $duration=(int)$data['delivery_minutes']*60; $shouldSend=$request->boolean('send_email');
   $started=\Illuminate\Support\Facades\DB::transaction(function() use ($shipment,$points,$now,$duration,$shouldSend,$data) {
    $current=Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
    if ($current->status === 'Livré') throw \Illuminate\Validation\ValidationException::withMessages(['route'=>'Un colis livré ne peut pas démarrer une nouvelle tournée.']);
    if ($current->simulation_started_at && $current->simulation_duration_seconds && $current->simulation_started_at->copy()->addSeconds($current->simulation_duration_seconds)->isFuture()) return false;
    $current->update(['latitude'=>$points[0][0],'longitude'=>$points[0][1], 'destination_latitude'=>$current->draft_destination_latitude,'destination_longitude'=>$current->draft_destination_longitude,'destination_approximate'=>false,'route_geometry'=>$points,'simulation_started_at'=>$now,'simulation_duration_seconds'=>$duration,'estimated_arrival_at'=>$now->copy()->addSeconds($duration),'status'=>'En cours de livraison','recipient_email'=>$shouldSend ? $data['recipient_email'] : $current->recipient_email,'dispatch_email_status'=>'not_sent','dispatch_email_accepted_at'=>null]);
    $current->events()->create(['status'=>'En cours de livraison','description'=>'L’estimation de tournée a été démarrée.','actor_id'=>auth()->id(),'occurred_at'=>$now]); return true;
   });
   if (!$started) return back()->withErrors(['route'=>'Une tournée est déjà en cours. Vous pouvez modifier son temps restant.']);
   if (!$shouldSend) return back()->with('success','Estimation de tournée démarrée. Aucun e-mail n’a été envoyé.');
   $result=$sender->send($shipment->fresh());
   if ($result==='accepted') return back()->with('success','Estimation de tournée démarrée. Le serveur de messagerie a accepté l’e-mail.');
   return back()->withErrors(['dispatch'=>'Tournée démarrée, mais l’envoi de l’e-mail n’a pas pu être confirmé. Vérifiez la messagerie avant de réessayer.']);
  })->name('admin.delivery.start');
  Route::post('/shipments/{shipment}/adjust-delivery', function(Request $request, Shipment $shipment) {
   $data=$request->validate(['remaining_minutes'=>'required|integer|min:1|max:525600']);
   if (!$shipment->simulation_started_at || !$shipment->simulation_duration_seconds || !$shipment->route_geometry) return back()->withErrors(['route'=>'Aucune estimation de tournée active.']);
   $elapsed=max(0, now()->timestamp-$shipment->simulation_started_at->timestamp); $fraction=min(1,$elapsed/$shipment->simulation_duration_seconds);
   if ($fraction>=1) return back()->withErrors(['route'=>'La tournée est terminée ; démarrez un nouveau trajet si nécessaire.']);
   $remaining=(int)$data['remaining_minutes']*60; $duration=(int)ceil($remaining/(1-$fraction)); $now=now();
   $shipment->update(['simulation_started_at'=>$now->copy()->subSeconds((int)round($duration*$fraction)),'simulation_duration_seconds'=>$duration,'estimated_arrival_at'=>$now->copy()->addSeconds($remaining)]);
   return back()->with('success','Temps restant mis à jour.');
  })->name('admin.delivery.adjust');
  Route::post('/shipments/{shipment}/position', function(Request $request, Shipment $shipment) {
   $data = $request->validate(['latitude'=>'nullable|numeric|between:-90,90|required_with:longitude','longitude'=>'nullable|numeric|between:-180,180|required_with:latitude','destination_latitude'=>'nullable|numeric|between:-90,90|required_with:destination_longitude','destination_longitude'=>'nullable|numeric|between:-180,180|required_with:destination_latitude','estimated_minutes'=>'nullable|integer|min:0|max:525600']);
   $destinationChanged = isset($data['destination_latitude'], $data['destination_longitude']) && ((float)$data['destination_latitude'] !== (float)$shipment->destination_latitude || (float)$data['destination_longitude'] !== (float)$shipment->destination_longitude);
   $shipment->update(['destination_approximate'=>$destinationChanged ? false : $shipment->destination_approximate, 'draft_route_geometry'=>$destinationChanged ? null : $shipment->draft_route_geometry, 'draft_route_seconds'=>$destinationChanged ? null : $shipment->draft_route_seconds, 'draft_destination_latitude'=>$destinationChanged ? null : $shipment->draft_destination_latitude, 'draft_destination_longitude'=>$destinationChanged ? null : $shipment->draft_destination_longitude, 'latitude'=>$data['latitude'] ?? $shipment->latitude, 'longitude'=>$data['longitude'] ?? $shipment->longitude, 'destination_latitude'=>$data['destination_latitude'] ?? $shipment->destination_latitude, 'destination_longitude'=>$data['destination_longitude'] ?? $shipment->destination_longitude, 'route_geometry'=>null, 'simulation_started_at'=>null, 'simulation_duration_seconds'=>null, 'estimated_arrival_at'=>isset($data['estimated_minutes']) ? now()->addMinutes((int) $data['estimated_minutes']) : $shipment->estimated_arrival_at]);
   return redirect()->route('admin.index')->with('success','Position et estimation enregistrées.');
  })->name('admin.position');
  Route::post('/shipments/{shipment}/events', function(Request $request, Shipment $shipment) {
   $data = $request->validate(['status'=>'required|in:En préparation,Pris en charge,En transit,En cours de livraison,Tentative échouée','description'=>'required|string|max:255','latitude'=>'nullable|numeric|between:-90,90|required_with:longitude','longitude'=>'nullable|numeric|between:-180,180|required_with:latitude']);
   \Illuminate\Support\Facades\DB::transaction(function() use ($shipment,$data) { $current=Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();if($current->status==='Livré') throw \Illuminate\Validation\ValidationException::withMessages(['status'=>'Un colis livré ne peut pas être modifié par cette action.']);$current->events()->create(['status'=>$data['status'],'description'=>$data['description'],'actor_id'=>auth()->id(),'occurred_at'=>now()]);$current->update(['status'=>$data['status'],'route_geometry'=>null,'simulation_started_at'=>null,'simulation_duration_seconds'=>null,'latitude'=>$data['latitude'] ?? $current->latitude,'longitude'=>$data['longitude'] ?? $current->longitude]); });
   app(\App\Services\StatusNotificationSender::class)->send($shipment->fresh(),$data['status']);
   return redirect()->route('admin.index')->with('success','Étape ajoutée.');
  })->name('admin.events');
  Route::post('/logout', function(Request $request) { auth()->logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return redirect('/'); })->name('admin.logout');
 });
});


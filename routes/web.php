<?php
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

Route::get('/dhl', function () {
 $html = file_get_contents(resource_path('views/dhl-source.html'));
 $html = preg_replace('/<head(\s[^>]*)?>/i', '$0<base href="https://www.dhl.de/">', $html, 1);
 return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
})->name('dhl.preview');

Route::get('/', function (Request $request) {
 $number = strtoupper(trim((string) $request->query('tracking', '')));
 $shipment = $number ? Shipment::with('events')->where('tracking_number', $number)->first() : null;
 return view('tracking', compact('number', 'shipment') + ['searched' => $number !== '']);
})->name('tracking');

Route::get('/informations/{slug}', function (string $slug) { $page = config('legal.'.$slug); abort_unless(is_array($page), 404); return view('legal', compact('page')); })->where('slug', '[a-z-]+')->name('legal.show');

Route::get('/signalement/{shipment:tracking_number}', function(Shipment $shipment) { return view('report', compact('shipment')); })->name('report.create');
Route::post('/signalement/{shipment:tracking_number}', function(Request $request, Shipment $shipment) {
 $data=$request->validate(['email'=>'required|email|max:255','message'=>'required|string|min:10|max:2000']);
 $shipment->reports()->create($data);
 return redirect()->route('tracking',['tracking'=>$shipment->tracking_number])->with('report_success','Votre signalement a bien été enregistré. Notre équipe pourra vous contacter à l’adresse indiquée.');
})->middleware('throttle:5,10')->name('report.store');

Route::get('/compte/inscription', fn() => view('account.register'))->name('account.register');
Route::post('/compte/inscription', function(Request $request) {
 $data=$request->validate(['name'=>'required|string|max:100','email'=>'required|email|max:255|unique:users,email','password'=>'required|string|min:12|confirmed']);
 $user=User::create($data); auth()->login($user); $request->session()->regenerate(); return redirect()->route('account.index');
})->middleware('throttle:5,1');
Route::get('/compte/connexion', fn() => view('account.login'))->name('account.login');
Route::post('/compte/connexion', function(Request $request) {
 $credentials=$request->validate(['email'=>'required|email','password'=>'required|string']);
 if(auth()->attempt($credentials+['is_admin'=>false])) { $request->session()->regenerate(); return redirect()->route('account.index'); }
 return back()->withErrors(['email'=>'Identifiants incorrects.'])->onlyInput('email');
})->middleware('throttle:5,1');
Route::get('/compte', function(Request $request) { if(!auth()->check()) return redirect()->route('account.login'); return view('account.index'); })->name('account.index');
Route::post('/compte/deconnexion', function(Request $request) { auth()->logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return redirect('/'); })->name('account.logout');

Route::get('/admin/login', fn() => view('admin.login'))->name('login');
Route::post('/admin/login', function(Request $request) {
 $credentials = $request->validate(['email'=>'required|email','password'=>'required|string']);
 if (auth()->attempt($credentials + ['is_admin'=>true])) { $request->session()->regenerate(); return redirect()->intended(route('admin.index')); }
 return back()->withErrors(['email'=>'Identifiants incorrects.'])->onlyInput('email');
})->middleware('throttle:5,1');
Route::middleware('auth')->prefix('admin')->group(function() {
 Route::middleware(\App\Http\Middleware\EnsureAdmin::class)->group(function() {
  Route::get('/', fn() => view('admin.index', ['shipments'=>Shipment::latest()->get(), 'reports'=>\App\Models\DeliveryReport::with('shipment')->latest()->get()]))->name('admin.index');
  Route::get('/shipments/{shipment}/document', fn(Shipment $shipment) => view('admin.shipment-document', compact('shipment')))->name('admin.shipments.document');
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
  Route::post('/shipments', function(Request $request) {
   $data = $request->validate(['parcel_name'=>'required|string|max:150','pickup_date'=>'nullable|date','delivery_min_days'=>'required|integer|min:1|max:365','delivery_max_days'=>'required|integer|gte:delivery_min_days|max:365','tracking_number'=>'required|string|max:80|unique:shipments,tracking_number','carrier'=>'required|string|max:100','destination'=>'required|string|max:255','status'=>'required|string|max:100','estimated_delivery'=>'nullable|date','latitude'=>'nullable|numeric|between:-90,90|required_with:longitude','longitude'=>'nullable|numeric|between:-180,180|required_with:latitude','destination_latitude'=>'nullable|numeric|between:-90,90|required_with:destination_longitude','destination_longitude'=>'nullable|numeric|between:-180,180|required_with:destination_latitude']);
   $data['origin'] = 'Karl-Marx-Straße 5, 16356 Ahrensfelde, Allemagne'; $data['tracking_number'] = strtoupper(trim($data['tracking_number'])); $data['simulated'] = true;
   try { $shipment = Shipment::create($data); } catch (\Illuminate\Database\UniqueConstraintViolationException $e) { return back()->withInput()->withErrors(['tracking_number'=>'Ce numéro existe déjà.']); }
   $shipment->events()->create(['status'=>$shipment->status,'description'=>'Le colis a été enregistré.','occurred_at'=>now()]);
   return redirect()->route('admin.index')->with('success','Colis créé.');
  })->name('admin.store');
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
  Route::post('/shipments/{shipment}/start-delivery', function(Request $request, Shipment $shipment) {
   $data=$request->validate(['delivery_minutes'=>'required|integer|min:1|max:525600']);
   $points=$shipment->draft_route_geometry;
   if (!is_array($points) || count($points)<2 || !$shipment->draft_route_seconds) return back()->withErrors(['route'=>'Calculez d’abord un itinéraire.']);
   $now=now(); $duration=(int)$data['delivery_minutes']*60;
   \Illuminate\Support\Facades\DB::transaction(function() use ($shipment,$points,$now,$duration) {
    $shipment->update(['latitude'=>$points[0][0],'longitude'=>$points[0][1], 'destination_latitude'=>$shipment->draft_destination_latitude,'destination_longitude'=>$shipment->draft_destination_longitude,'destination_approximate'=>false,'route_geometry'=>$points,'simulation_started_at'=>$now,'simulation_duration_seconds'=>$duration,'estimated_arrival_at'=>$now->copy()->addSeconds($duration),'status'=>'En cours de livraison']);
    $shipment->events()->create(['status'=>'En cours de livraison','description'=>'La tournée a été démarrée.','occurred_at'=>$now]);
   });
   return back()->with('success','Tournée simulée démarrée avec la durée choisie.');
  })->name('admin.delivery.start');
  Route::post('/shipments/{shipment}/adjust-delivery', function(Request $request, Shipment $shipment) {
   $data=$request->validate(['remaining_minutes'=>'required|integer|min:1|max:525600']);
   if (!$shipment->simulation_started_at || !$shipment->simulation_duration_seconds || !$shipment->route_geometry) return back()->withErrors(['route'=>'Aucune tournée simulée active.']);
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
   $data = $request->validate(['status'=>'required|string|max:100','description'=>'required|string|max:255','latitude'=>'nullable|numeric|between:-90,90|required_with:longitude','longitude'=>'nullable|numeric|between:-180,180|required_with:latitude']);
   \Illuminate\Support\Facades\DB::transaction(function() use ($shipment,$data) { $shipment->events()->create(['status'=>$data['status'],'description'=>$data['description'],'occurred_at'=>now()]); $shipment->update(['status'=>$data['status'],'route_geometry'=>null,'simulation_started_at'=>null,'simulation_duration_seconds'=>null,'latitude'=>$data['latitude'] ?? $shipment->latitude,'longitude'=>$data['longitude'] ?? $shipment->longitude]); });
   return redirect()->route('admin.index')->with('success','Étape ajoutée.');
  })->name('admin.events');
  Route::post('/logout', function(Request $request) { auth()->logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return redirect('/'); })->name('admin.logout');
 });
});


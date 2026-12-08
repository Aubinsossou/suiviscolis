<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\AdminActivityNotifier;
use App\Services\DispatchEmailSender;
use App\Services\RoutePreview;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminRouteController extends Controller
{
    public function geocode(Request $request)
    {
        $data = $request->validate(['address' => 'required|string|min:5|max:255']);
        $key = config('services.geoapify.key');
        if (! $key) {
            return response()->json(['message' => 'La recherche d’adresse nécessite une clé Geoapify. Vous pouvez placer la destination manuellement sur la carte.'], 503);
        }
        try {
            $response = Http::timeout(8)->get('https://api.geoapify.com/v1/geocode/search', ['text' => $data['address'], 'format' => 'json', 'limit' => 5, 'apiKey' => $key]);
            if (! $response->successful()) {
                return response()->json(['message' => 'La recherche est momentanément indisponible.'], 502);
            }
            $results = collect($response->json('results', []))->filter(fn ($r) => isset($r['lat'], $r['lon'], $r['formatted']))->map(fn ($r) => ['label' => $r['formatted'], 'lat' => $r['lat'], 'lng' => $r['lon']])->values();

            return response()->json(['results' => $results]);
        } catch (ConnectionException $e) {
            return response()->json(['message' => 'La recherche est momentanément indisponible.'], 502);
        }
    }

    public function routePreview(Request $request, RoutePreview $calculator)
    {
        $data = $request->validate(['destination' => 'required|string|min:5|max:255', 'destination_latitude' => 'nullable|numeric|between:-90,90|required_with:destination_longitude', 'destination_longitude' => 'nullable|numeric|between:-180,180|required_with:destination_latitude']);
        $route = $calculator->calculate($data['destination'], isset($data['destination_latitude']) ? (float) $data['destination_latitude'] : null, isset($data['destination_longitude']) ? (float) $data['destination_longitude'] : null);
        $token = (string) Str::uuid();
        $request->session()->put('admin_route_preview', ['token' => $token, 'destination' => $data['destination'], 'route' => $route, 'expires' => now()->addMinutes(30)->timestamp]);

        return response()->json(['token' => $token, 'points' => $route['points'], 'seconds' => $route['seconds'], 'latitude' => $route['latitude'], 'longitude' => $route['longitude']])->header('Cache-Control', 'private, no-store');
    }

    public function simulation(Shipment $shipment)
    {
        $key = config('services.geoapify.key');
        if (! $key) {
            return back()->withErrors(['route' => 'Une clé Geoapify est nécessaire pour calculer le trajet.']);
        }
        try {
            $origin = Http::timeout(10)->get('https://api.geoapify.com/v1/geocode/search', ['text' => $shipment->origin, 'format' => 'json', 'limit' => 1, 'apiKey' => $key]);
            $start = $origin->json('results.0');
            if (! $origin->successful() || ! isset($start['lat'], $start['lon'])) {
                return back()->withErrors(['route' => 'Adresse de départ introuvable.']);
            }
            $lat = $shipment->destination_approximate ? null : $shipment->destination_latitude;
            $lng = $shipment->destination_approximate ? null : $shipment->destination_longitude;
            if ($lat === null || $lng === null) {
                $destination = Http::timeout(10)->get('https://api.geoapify.com/v1/geocode/search', ['text' => $shipment->destination, 'format' => 'json', 'limit' => 1, 'apiKey' => $key]);
                $end = $destination->json('results.0');
                if (! $destination->successful() || ! isset($end['lat'], $end['lon'])) {
                    return back()->withErrors(['route' => 'Adresse de livraison introuvable. Placez-la sur la carte.']);
                }
                $lat = $end['lat'];
                $lng = $end['lon'];
            }
            $route = Http::timeout(15)->get('https://api.geoapify.com/v1/routing', ['waypoints' => $start['lat'].','.$start['lon'].'|'.$lat.','.$lng, 'mode' => 'drive', 'apiKey' => $key]);
            $feature = $route->json('features.0');
            $lines = data_get($feature, 'geometry.coordinates');
            $seconds = data_get($feature, 'properties.time');
            if (! $route->successful() || data_get($feature, 'geometry.type') !== 'MultiLineString' || ! is_array($lines) || ! is_numeric($seconds) || $seconds <= 0) {
                return back()->withErrors(['route' => 'Impossible de calculer un trajet pour ces adresses.']);
            }
            $points = [];
            foreach ($lines as $line) {
                foreach ($line as $point) {
                    if (is_array($point) && count($point) >= 2 && is_numeric($point[0]) && is_numeric($point[1])) {
                        $points[] = [(float) $point[1], (float) $point[0]];
                    }
                }
            }
            if (count($points) < 2) {
                return back()->withErrors(['route' => 'Le trajet retourné est incomplet.']);
            }
            $shipment->update(['draft_route_geometry' => $points, 'draft_route_seconds' => (int) ceil($seconds), 'draft_destination_latitude' => $lat, 'draft_destination_longitude' => $lng]);

            return back()->with('success', 'Itinéraire calculé. Vérifiez et ajustez la durée avant de démarrer la tournée.');
        } catch (ConnectionException $e) {
            return back()->withErrors(['route' => 'Le service de calcul est indisponible.']);
        }
    }

    public function window(Request $request, Shipment $shipment)
    {
        $data = $request->validate(['pickup_date' => 'nullable|date', 'delivery_min_days' => 'required|integer|min:1|max:365', 'delivery_max_days' => 'required|integer|gte:delivery_min_days|max:365']);
        $shipment->update($data);

        return back()->with('success', 'Délai de livraison enregistré.');
    }

    public function deliveryStart(Request $request, Shipment $shipment, DispatchEmailSender $sender)
    {
        $data = $request->validate(['delivery_minutes' => 'required|integer|min:1|max:525600', 'send_email' => 'nullable|boolean', 'recipient_email' => 'required_if:send_email,1|nullable|email|max:255']);
        $points = $shipment->draft_route_geometry;
        if (! is_array($points) || count($points) < 2 || ! $shipment->draft_route_seconds) {
            return back()->withErrors(['route' => 'Calculez d’abord un itinéraire.']);
        }
        $now = now();
        $duration = (int) $data['delivery_minutes'] * 60;
        $shouldSend = $request->boolean('send_email');
        $started = DB::transaction(function () use ($shipment, $points, $now, $duration, $shouldSend, $data) {
            $current = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            if ($current->status === 'Livré') {
                throw ValidationException::withMessages(['route' => 'Un colis livré ne peut pas démarrer une nouvelle tournée.']);
            }
            if ($current->simulation_started_at && $current->simulation_duration_seconds && $current->simulation_started_at->copy()->addSeconds($current->simulation_duration_seconds)->isFuture()) {
                return false;
            }
            $current->update(['latitude' => $points[0][0], 'longitude' => $points[0][1], 'destination_latitude' => $current->draft_destination_latitude, 'destination_longitude' => $current->draft_destination_longitude, 'destination_approximate' => false, 'route_geometry' => $points, 'simulation_started_at' => $now, 'simulation_duration_seconds' => $duration, 'estimated_arrival_at' => $now->copy()->addSeconds($duration), 'status' => 'En cours de livraison', 'recipient_email' => $shouldSend ? $data['recipient_email'] : $current->recipient_email, 'dispatch_email_status' => 'not_sent', 'dispatch_email_accepted_at' => null]);
            $current->events()->create(['status' => 'En cours de livraison', 'description' => 'L’estimation de tournée a été démarrée.', 'actor_id' => auth()->id(), 'occurred_at' => $now]);

            return true;
        });
        if (! $started) {
            return back()->withErrors(['route' => 'Une tournée est déjà en cours. Vous pouvez modifier son temps restant.']);
        }
        app(AdminActivityNotifier::class)->routeStarted($shipment->fresh());
        if (! $shouldSend) {
            return back()->with('success', 'Estimation de tournée démarrée. Aucun e-mail demandé pour le destinataire.');
        }
        $result = $sender->send($shipment->fresh());
        if ($result === 'accepted') {
            return back()->with('success', 'Estimation de tournée démarrée. Le serveur de messagerie a accepté l’e-mail.');
        }

        return back()->withErrors(['dispatch' => 'Tournée démarrée, mais l’envoi de l’e-mail n’a pas pu être confirmé. Vérifiez la messagerie avant de réessayer.']);
    }

    public function deliveryAdjust(Request $request, Shipment $shipment)
    {
        $data = $request->validate(['remaining_minutes' => 'required|integer|min:1|max:525600']);
        if (! $shipment->simulation_started_at || ! $shipment->simulation_duration_seconds || ! $shipment->route_geometry) {
            return back()->withErrors(['route' => 'Aucune estimation de tournée active.']);
        }
        $elapsed = max(0, now()->timestamp - $shipment->simulation_started_at->timestamp);
        $fraction = min(1, $elapsed / $shipment->simulation_duration_seconds);
        if ($fraction >= 1) {
            return back()->withErrors(['route' => 'La tournée est terminée ; démarrez un nouveau trajet si nécessaire.']);
        }
        $remaining = (int) $data['remaining_minutes'] * 60;
        $duration = (int) ceil($remaining / (1 - $fraction));
        $now = now();
        $shipment->update(['simulation_started_at' => $now->copy()->subSeconds((int) round($duration * $fraction)), 'simulation_duration_seconds' => $duration, 'estimated_arrival_at' => $now->copy()->addSeconds($remaining)]);

        return back()->with('success', 'Temps restant mis à jour.');
    }

    public function position(Request $request, Shipment $shipment)
    {
        $data = $request->validate(['latitude' => 'nullable|numeric|between:-90,90|required_with:longitude', 'longitude' => 'nullable|numeric|between:-180,180|required_with:latitude', 'destination_latitude' => 'nullable|numeric|between:-90,90|required_with:destination_longitude', 'destination_longitude' => 'nullable|numeric|between:-180,180|required_with:destination_latitude', 'estimated_minutes' => 'nullable|integer|min:0|max:525600']);
        $destinationChanged = isset($data['destination_latitude'], $data['destination_longitude']) && ((float) $data['destination_latitude'] !== (float) $shipment->destination_latitude || (float) $data['destination_longitude'] !== (float) $shipment->destination_longitude);
        $shipment->update(['destination_approximate' => $destinationChanged ? false : $shipment->destination_approximate, 'draft_route_geometry' => $destinationChanged ? null : $shipment->draft_route_geometry, 'draft_route_seconds' => $destinationChanged ? null : $shipment->draft_route_seconds, 'draft_destination_latitude' => $destinationChanged ? null : $shipment->draft_destination_latitude, 'draft_destination_longitude' => $destinationChanged ? null : $shipment->draft_destination_longitude, 'latitude' => $data['latitude'] ?? $shipment->latitude, 'longitude' => $data['longitude'] ?? $shipment->longitude, 'destination_latitude' => $data['destination_latitude'] ?? $shipment->destination_latitude, 'destination_longitude' => $data['destination_longitude'] ?? $shipment->destination_longitude, 'route_geometry' => null, 'simulation_started_at' => null, 'simulation_duration_seconds' => null, 'estimated_arrival_at' => isset($data['estimated_minutes']) ? now()->addMinutes((int) $data['estimated_minutes']) : $shipment->estimated_arrival_at]);

        return redirect()->route('admin.index')->with('success', 'Position et estimation enregistrées.');
    }
}

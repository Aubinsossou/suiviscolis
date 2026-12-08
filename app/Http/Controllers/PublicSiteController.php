<?php

namespace App\Http\Controllers;

use App\Models\DeliveryProof;
use App\Models\DeliveryRequest;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class PublicSiteController extends Controller
{
    public function robots()
    {
        $base = rtrim(config('seo.site_url'), '/');

        return response("User-agent: *\nAllow: /\nSitemap: {$base}/sitemap.xml\n", 200)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap()
    {
        $base = rtrim(config('seo.site_url'), '/');

        return response()->view('sitemap', ['base' => $base])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function dhlPreview()
    {
        $html = file_get_contents(resource_path('views/dhl-source.html'));
        $html = preg_replace('/<head(\s[^>]*)?>/i', '$0<base href="https://www.dhl.de/">', $html, 1);

        return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8')->header('Content-Security-Policy', 'sandbox allow-scripts allow-forms allow-popups allow-top-navigation-by-user-activation');
    }

    public function tracking(Request $request)
    {
        $number = strtoupper(trim((string) $request->query('sendungsnummer', $request->query('tracking', ''))));
        $shipment = $number ? Shipment::with('events')->where('tracking_number', $number)->first() : null;
        $window = $shipment?->deliveryWindow();
        $etaFallback = $window ? 'Vom '.$window[0]->format('d.m.Y').' bis '.$window[1]->format('d.m.Y') : $shipment?->estimated_delivery?->format('d/m/Y') ?? 'Noch zu bestätigen';
        $mapData = $shipment ? ['name' => $shipment->parcel_name ?: 'Paket '.$shipment->tracking_number, 'originFallback' => $shipment->origin === 'Karl-Marx-Straße 5, 16356 Ahrensfelde, Allemagne', 'origin' => str_replace(', Allemagne', ', Deutschland', $shipment->origin), 'destination' => str_replace(', Allemagne', ', Deutschland', $shipment->destination), 'lat' => $shipment->latitude === null ? null : (float) $shipment->latitude, 'lng' => $shipment->longitude === null ? null : (float) $shipment->longitude, 'destApprox' => (bool) $shipment->destination_approximate, 'destLat' => $shipment->destination_latitude === null ? null : (float) $shipment->destination_latitude, 'destLng' => $shipment->destination_longitude === null ? null : (float) $shipment->destination_longitude, 'route' => $shipment->route_geometry, 'started' => $shipment->simulation_started_at?->toIso8601String(), 'duration' => $shipment->simulation_duration_seconds] : null;
        $organization = ['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => 'ArkonaGo', 'url' => rtrim(config('seo.site_url'), '/').'/', 'logo' => rtrim(config('seo.site_url'), '/').'/images/arkonago.png'];

        return view('tracking', compact('number', 'shipment', 'etaFallback', 'mapData', 'organization') + ['searched' => $number !== '']);
    }

    public function requestDeliveryChange(Request $request, Shipment $shipment)
    {
        $validator = Validator::make($request->all(), ['type' => 'required|in:changement_date,instruction', 'requested_date' => 'nullable|date|after_or_equal:today|required_if:type,changement_date', 'message' => 'required|string|min:5|max:1000', 'postal_code' => 'required|string|min:2|max:20|regex:/^[\pL\pN][\pL\pN\s-]*$/u']);
        if ($validator->fails()) {
            return redirect()->route('tracking', ['sendungsnummer' => $shipment->tracking_number])->withErrors($validator)->withInput($request->except('postal_code'))->withFragment('anfrage');
        }
        $data = $validator->validated();
        $postal = strtoupper(preg_replace('/[\s-]+/u', '', trim($data['postal_code'])));
        if (! $shipment->postal_code_hash || ! Hash::check($postal, $shipment->postal_code_hash)) {
            return redirect()->route('tracking', ['sendungsnummer' => $shipment->tracking_number])->withErrors(['postal_code' => 'Die Überprüfung ist fehlgeschlagen. Bitte prüfen Sie die Postleitzahl oder kontaktieren Sie den Kundenservice.'])->withInput($request->except('postal_code'))->withFragment('anfrage');
        }
        unset($data['postal_code']);
        DeliveryRequest::create($data + ['shipment_id' => $shipment->id]);

        return redirect()->route('tracking', ['sendungsnummer' => $shipment->tracking_number])->with('report_success', 'Ihre Anfrage wurde gespeichert und wird von unserem Team geprüft.')->withFragment('karte');
    }

    public function proof(Request $request, Shipment $shipment)
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'customer' && $user->is_active && $user->hasVerifiedEmail() && $shipment->recipient_email && strcasecmp($user->email, $shipment->recipient_email) === 0, 403);
        $proof = DeliveryProof::where('shipment_id', $shipment->id)->firstOrFail();
        $driver = User::find($proof->driver_id);

        return response()->view('admin.delivery-proof', compact('shipment', 'proof', 'driver'))->header('Cache-Control', 'private, no-store');
    }

    public function showInformation(string $slug)
    {
        $key = config('legal-routes.'.$slug);
        $page = $key ? config('legal.'.$key) : null;
        abort_unless(is_array($page), 404);

        return view('legal', compact('page', 'slug'));
    }

    public function redirectLegacyInformation(string $slug)
    {
        $translated = array_search($slug, config('legal-routes'), true);
        abort_if($translated === false, 404);

        return redirect()->route('legal.show', ['slug' => $translated], 301);
    }
}

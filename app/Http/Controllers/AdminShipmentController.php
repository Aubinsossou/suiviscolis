<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAdminShipmentRequest;
use App\Models\DeliveryProof;
use App\Models\Shipment;
use App\Models\User;
use App\Services\AdminActivityNotifier;
use App\Services\DispatchEmailSender;
use App\Services\StatusNotificationSender;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Picqer\Barcode\Renderers\SvgRenderer;
use Picqer\Barcode\Types\TypeCode128;

class AdminShipmentController extends Controller
{
    public function shipmentsTrash()
    {
        return view('admin.shipment-trash', ['shipments' => Shipment::onlyTrashed()->latest('deleted_at')->paginate(30)]);
    }

    public function shipmentsDelete(Shipment $shipment)
    {
        $shipment->delete();

        return redirect()->route('admin.index')->with('success', 'Colis placé dans la corbeille. Son suivi n’est plus accessible.');
    }

    public function shipmentsRestore(string $id)
    {
        $shipment = Shipment::onlyTrashed()->findOrFail($id);
        $shipment->restore();

        return redirect()->route('admin.shipments.trash')->with('success', 'Colis restauré avec son numéro et son historique.');
    }

    public function shipmentsDocument(Request $request, Shipment $shipment)
    {
        $view = $request->query('format') === 'thermal'
            ? 'admin.shipment-document-thermal'
            : 'admin.shipment-document';

        return view($view, compact('shipment'));
    }

    public function notifications(Request $request, Shipment $shipment)
    {
        $data = $request->validate(['recipient_email' => 'nullable|email|max:255', 'status_notifications' => 'nullable|boolean']);
        if ($request->boolean('status_notifications') && empty($data['recipient_email'])) {
            return back()->withErrors(['recipient_email' => 'Une adresse e-mail est nécessaire pour activer les notifications.']);
        }
        $shipment->update(['recipient_email' => $data['recipient_email'] ?? null, 'status_notifications' => $request->boolean('status_notifications')]);

        return back()->with('success', 'Préférences de notification enregistrées.');
    }

    public function label(Shipment $shipment)
    {
        $barcode = (new TypeCode128)->getBarcode($shipment->tracking_number);
        $renderer = new SvgRenderer;
        $renderer->setSvgType($renderer::TYPE_SVG_INLINE);
        $svg = $renderer->render($barcode, 450, 80);

        return view('admin.shipment-label', compact('shipment', 'svg'));
    }

    public function store(StoreAdminShipmentRequest $request, DispatchEmailSender $sender)
    {
        $data = $request->validated();
        $preview = $request->session()->get('admin_route_preview');
        if (! $preview || ! hash_equals((string) $preview['token'], $data['route_token']) || $preview['expires'] <= now()->timestamp || $preview['destination'] !== $data['destination']) {
            return back()->withInput()->withErrors(['route' => 'Calculez à nouveau l’itinéraire pour cette adresse avant de créer le trajet.']);
        }
        $route = $preview['route'];
        $shouldSend = $request->boolean('send_email');
        $now = now();
        $duration = (int) $data['delivery_minutes'] * 60;
        if (! empty($data['postal_code'])) {
            $data['postal_code_hash'] = Hash::make(strtoupper(preg_replace('/[\s-]+/u', '', trim($data['postal_code']))));
        }
        unset($data['postal_code'], $data['route_token'], $data['delivery_minutes'], $data['send_email']);
        $data['creation_token'] = $preview['token'];
        $data['origin'] = 'Lindenallee 26, 17213 Malchow, Allemagne';
        $data['tracking_number'] = ! empty($data['tracking_number']) ? strtoupper(trim($data['tracking_number'])) : 'KS-'.strtoupper(bin2hex(random_bytes(8)));
        $data['simulated'] = true;
        $data += ['latitude' => $route['points'][0][0], 'longitude' => $route['points'][0][1], 'destination_latitude' => $route['latitude'], 'destination_longitude' => $route['longitude'], 'destination_approximate' => false, 'route_geometry' => $route['points'], 'simulation_started_at' => $now, 'simulation_duration_seconds' => $duration, 'estimated_arrival_at' => $now->copy()->addSeconds($duration), 'status' => 'En cours de livraison', 'dispatch_email_status' => 'not_sent'];
        try {
            $shipment = DB::transaction(function () use ($data, $request, $now) {
                $shipment = Shipment::create($data);
                $shipment->events()->create(['status' => 'En cours de livraison', 'description' => 'L’estimation de tournée a été démarrée.', 'actor_id' => $request->user()->id, 'occurred_at' => $now]);

                return $shipment;
            });
        } catch (UniqueConstraintViolationException $e) {
            return back()->withInput()->withErrors(['route' => 'Ce trajet a déjà été créé ou ce numéro de suivi est déjà utilisé. Vérifiez la liste des colis.']);
        }
        $request->session()->forget('admin_route_preview');
        app(AdminActivityNotifier::class)->routeStarted($shipment);
        if (! $shouldSend) {
            return redirect()->route('admin.index')->with('success', 'Colis créé et trajet démarré. Aucun e-mail demandé pour le destinataire.');
        }
        $result = $sender->send($shipment);

        return $result === 'accepted' ? redirect()->route('admin.index')->with('success', 'Colis créé, trajet démarré et e-mail accepté par le serveur.') : redirect()->route('admin.index')->withErrors(['dispatch' => 'Colis créé et trajet démarré, mais l’envoi de l’e-mail n’est pas confirmé. Vérifiez le statut avant de réessayer.']);
    }

    public function deliveryCode(Shipment $shipment)
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $saved = DB::transaction(function () use ($shipment, $code) {
            $current = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            if ($current->status === 'Livré') {
                return false;
            }
            $current->update(['delivery_code_hash' => Hash::make($code), 'delivery_code_encrypted' => $code]);

            return true;
        });
        if (! $saved) {
            return back()->withErrors(['delivery_code' => 'Ce colis est déjà livré.']);
        }

        return back()->with('delivery_code', ['tracking' => $shipment->tracking_number, 'code' => $code]);
    }

    public function deliveryCodeShow(Shipment $shipment)
    {
        if ($shipment->status === 'Livré' || ! $shipment->delivery_code_hash || ! $shipment->getRawOriginal('delivery_code_encrypted')) {
            return back()->withErrors(['delivery_code' => 'Aucun code consultable. Si nécessaire, générez un nouveau code.']);
        }
        try {
            $code = $shipment->delivery_code_encrypted;
        } catch (DecryptException $e) {
            return back()->withErrors(['delivery_code' => 'Code indisponible. Générez un nouveau code.']);
        }

        return back()->with('delivery_code', ['tracking' => $shipment->tracking_number, 'code' => $code]);
    }

    public function assign(Request $request, Shipment $shipment)
    {
        $data = $request->validate(['driver_id' => 'nullable|integer|exists:users,id']);
        $driver = empty($data['driver_id']) ? null : User::where('id', $data['driver_id'])->where('role', 'driver')->where('is_admin', false)->where('is_active', true)->firstOrFail();
        $shipment->update(['driver_id' => $driver?->id]);

        return back()->with('success', 'Attribution du colis mise à jour.');
    }

    public function proof(Shipment $shipment)
    {
        $proof = DeliveryProof::where('shipment_id', $shipment->id)->firstOrFail();
        $driver = User::find($proof->driver_id);

        return view('admin.delivery-proof', compact('shipment', 'proof', 'driver'));
    }

    public function postal(Request $request, Shipment $shipment)
    {
        $data = $request->validate(['postal_code' => 'required|string|min:2|max:20|regex:/^[\pL\pN][\pL\pN\s-]*$/u']);
        $shipment->update(['postal_code_hash' => Hash::make(strtoupper(preg_replace('/[\s-]+/u', '', trim($data['postal_code']))))]);

        return back()->with('success', 'Code postal enregistré pour valider les demandes de modification.');
    }

    public function dispatchEmail(Request $request, Shipment $shipment, DispatchEmailSender $sender)
    {
        if (! $shipment->simulation_started_at) {
            return back()->withErrors(['dispatch' => 'Démarrez d’abord la tournée.']);
        }
        $result = $sender->send($shipment, $request->boolean('confirm_retry'));
        if ($result === 'accepted') {
            return back()->with('success', 'Le message a été accepté par le serveur de messagerie.');
        }

        return back()->withErrors(['dispatch' => 'Envoi non effectué ou résultat non confirmé. Vérifiez la configuration et l’état du message.']);
    }

    public function events(Request $request, Shipment $shipment)
    {
        $data = $request->validate(['status' => 'required|in:En préparation,Pris en charge,En transit,En cours de livraison,Tentative échouée', 'description' => 'required|string|max:255', 'latitude' => 'nullable|numeric|between:-90,90|required_with:longitude', 'longitude' => 'nullable|numeric|between:-180,180|required_with:latitude']);
        DB::transaction(function () use ($shipment, $data) {
            $current = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            if ($current->status === 'Livré') {
                throw ValidationException::withMessages(['status' => 'Un colis livré ne peut pas être modifié par cette action.']);
            }
            $current->events()->create(['status' => $data['status'], 'description' => $data['description'], 'actor_id' => auth()->id(), 'occurred_at' => now()]);
            $current->update(['status' => $data['status'], 'route_geometry' => null, 'simulation_started_at' => null, 'simulation_duration_seconds' => null, 'latitude' => $data['latitude'] ?? $current->latitude, 'longitude' => $data['longitude'] ?? $current->longitude]);
        });
        app(StatusNotificationSender::class)->send($shipment->fresh(), $data['status']);

        return redirect()->route('admin.index')->with('success', 'Étape ajoutée.');
    }
}

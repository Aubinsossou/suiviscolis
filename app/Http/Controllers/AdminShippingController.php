<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveShippingRateRequest;
use App\Models\Shipment;
use App\Models\ShippingRate;
use App\Models\ShippingRequest;
use App\Services\DeliveryStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AdminShippingController extends Controller
{
    public function index()
    {
        return view('admin.shipping', ['requests' => ShippingRequest::with('shipment')->latest()->get(), 'rates' => ShippingRate::orderBy('destination_country')->orderBy('price_cents')->get()]);
    }

    public function shippingPaid(Request $request, ShippingRequest $shippingRequest)
    {
        $updated = ShippingRequest::whereKey($shippingRequest->id)->whereNotNull('shipment_id')->whereNull('paid_at')->update(['paid_at' => now(), 'paid_recorded_by' => $request->user()->id]);

        return $updated ? back()->with('success', 'Paiement enregistré.') : back()->withErrors(['shipping' => 'Le colis doit être créé et le paiement ne doit pas déjà être enregistré.']);
    }

    public function shippingReceive(Request $request, ShippingRequest $shippingRequest)
    {
        DB::transaction(function () use ($request, $shippingRequest) {
            $order = ShippingRequest::whereKey($shippingRequest->id)->lockForUpdate()->firstOrFail();
            if (! $order->shipment_id) {
                throw ValidationException::withMessages(['shipping' => 'Créez le colis avant de confirmer sa réception.']);
            }
            $shipment = Shipment::whereKey($order->shipment_id)->lockForUpdate()->firstOrFail();
            if ($shipment->origin !== 'Lindenallee 26, 17213 Malchow, Allemagne') {
                throw ValidationException::withMessages(['shipping' => 'Le départ de ce colis ne correspond pas au dépôt de Malchow.']);
            }
            DeliveryStatus::ensureAllowed($shipment->status, 'Pris en charge');
            $shipment->update(['status' => 'Pris en charge']);
            $shipment->events()->create(['status' => 'Pris en charge', 'description' => 'Colis réceptionné au dépôt de Malchow.', 'actor_id' => $request->user()->id, 'occurred_at' => now()]);
        });

        return back()->with('success', 'Réception au dépôt enregistrée.');
    }

    public function ratesStore(SaveShippingRateRequest $request)
    {
        $data = $request->rateAttributes();
        $data['active'] = true;
        ShippingRate::create($data);

        return back()->with('success', 'Tarif ajouté.');
    }

    public function ratesUpdate(SaveShippingRateRequest $request, ShippingRate $rate)
    {
        $data = $request->rateAttributes();
        $rate->update($data);

        return back()->with('success', 'Tarif mis à jour.');
    }

    public function ratesActivation(Request $request, ShippingRate $rate)
    {
        $data = $request->validate(['active' => 'required|boolean']);
        $rate->update(['active' => $data['active']]);

        return back()->with('success', 'Disponibilité du tarif modifiée.');
    }

    public function shippingStatus(Request $request, ShippingRequest $shippingRequest)
    {
        $data = $request->validate(['status' => 'required|in:nouvelle,en_cours,refusee']);
        $updated = ShippingRequest::whereKey($shippingRequest->id)->whereNull('shipment_id')->update($data);
        if (! $updated) {
            return back()->withErrors(['status' => 'Cette demande a déjà été transformée en colis.']);
        }

        return back()->with('success', 'Demande mise à jour.');
    }

    public function shippingConvert(Request $request, ShippingRequest $shippingRequest)
    {
        $data = $request->validate(['origin_mode' => 'required|in:malchow,sender']);
        $result = DB::transaction(function () use ($shippingRequest, $request, $data) {
            $order = ShippingRequest::whereKey($shippingRequest->id)->lockForUpdate()->firstOrFail();
            if ($order->shipment_id || $order->status === 'refusee') {
                return false;
            }
            $sender = $order->sender_name.', '.$order->sender_address.', '.$order->sender_postal_code.' '.$order->sender_city.', '.$order->sender_country;
            $receiver = $order->recipient_name.', '.$order->recipient_address.', '.$order->recipient_postal_code.' '.$order->recipient_city.', '.$order->recipient_country;
            $shipment = Shipment::create(['tracking_number' => 'KS-'.strtoupper(bin2hex(random_bytes(8))), 'parcel_name' => $order->contents, 'carrier' => 'ArkonaGo', 'origin' => $data['origin_mode'] === 'sender' ? $sender : 'Lindenallee 26, 17213 Malchow, Allemagne', 'destination' => $receiver, 'recipient_email' => $order->recipient_email, 'postal_code_hash' => Hash::make(strtoupper(preg_replace('/[\s-]+/u', '', trim($order->recipient_postal_code)))), 'status' => 'En préparation', 'source_type' => 'individual', 'delivery_min_days' => 1, 'delivery_max_days' => 3, 'simulated' => true]);
            $shipment->events()->create(['status' => 'En préparation', 'description' => 'Colis créé à partir de la demande d’expédition.', 'actor_id' => $request->user()->id, 'occurred_at' => now()]);
            $order->update(['shipment_id' => $shipment->id, 'status' => 'colis_cree']);

            return true;
        });

        return $result ? back()->with('success', 'Colis créé. Vérifiez les détails avant la prise en charge.') : back()->withErrors(['shipping' => 'Cette demande est refusée ou déjà transformée en colis.']);
    }
}

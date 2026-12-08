<?php

namespace App\Http\Controllers;

use App\Models\DeliveryProof;
use App\Models\Shipment;
use App\Services\DeliveryProofSender;
use App\Services\DeliveryStatus;
use App\Services\StatusNotificationSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class DriverController extends Controller
{
    public function login()
    {
        return view('driver.login');
    }

    public function authenticate(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (auth()->attempt($data + ['role' => 'driver', 'is_admin' => false, 'is_active' => true])) {
            $request->session()->regenerate();

            return redirect()->route('driver.index');
        }

        return back()->withErrors(['email' => 'Identifiants incorrects.'])->onlyInput('email');
    }

    public function index(Request $request)
    {
        return view('driver.index', ['shipments' => Shipment::where('driver_id', $request->user()->id)->orderByDesc('created_at')->get()]);
    }

    public function event(Request $request, Shipment $shipment)
    {
        abort_unless($shipment->driver_id === $request->user()->id, 403);
        $data = $request->validate(['status' => 'required|in:Pris en charge,En transit,En cours de livraison,Tentative échouée', 'description' => 'nullable|string|max:255']);
        DB::transaction(function () use ($shipment, $data, $request) {
            $current = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            abort_unless($current->driver_id === $request->user()->id, 403);
            DeliveryStatus::ensureAllowed($current->status, $data['status']);
            $current->update(['status' => $data['status'], 'route_geometry' => null, 'simulation_started_at' => null, 'simulation_duration_seconds' => null, 'estimated_arrival_at' => null]);
            $current->events()->create(['status' => $data['status'], 'description' => $data['description'] ?? null ?: 'Statut mis à jour par le livreur.', 'actor_id' => $request->user()->id, 'occurred_at' => now()]);
        });
        app(StatusNotificationSender::class)->send($shipment->fresh(), $data['status']);

        return back()->with('success', 'Étape enregistrée.');
    }

    public function deliver(Request $request, Shipment $shipment)
    {
        abort_unless($shipment->driver_id === $request->user()->id, 403);
        $data = $request->validate(['recipient_name' => 'required|string|max:150', 'confirmation_code' => 'required|digits:6', 'note' => 'nullable|string|max:500']);
        $limit = 'delivery-confirmation:'.$request->user()->id.':'.$shipment->id;
        if (RateLimiter::tooManyAttempts($limit, 5)) {
            return back()->withErrors(['confirmation_code' => 'Trop de tentatives. Réessayez plus tard.']);
        }
        if (! $shipment->delivery_code_hash || ! Hash::check($data['confirmation_code'], $shipment->delivery_code_hash)) {
            RateLimiter::hit($limit, 600);

            return back()->withErrors(['confirmation_code' => 'Code de livraison incorrect ou non configuré.']);
        }
        RateLimiter::clear($limit);
        DB::transaction(function () use ($shipment, $data, $request) {
            $current = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            abort_unless($current->driver_id === $request->user()->id, 403);
            abort_if(DeliveryProof::where('shipment_id', $current->id)->exists(), 422);
            if (! $current->delivery_code_hash || ! Hash::check($data['confirmation_code'], $current->delivery_code_hash)) {
                throw ValidationException::withMessages(['confirmation_code' => 'Le code de livraison a changé.']);
            }
            DeliveryStatus::ensureAllowed($current->status, 'Livré');
            $now = now();
            DeliveryProof::create(['shipment_id' => $current->id, 'driver_id' => $request->user()->id, 'recipient_name' => $data['recipient_name'], 'note' => $data['note'] ?? null, 'verification_method' => 'code', 'delivered_at' => $now]);
            $current->update(['status' => 'Livré', 'delivery_code_hash' => null, 'delivery_code_encrypted' => null, 'route_geometry' => null, 'simulation_started_at' => null, 'simulation_duration_seconds' => null, 'estimated_arrival_at' => null]);
            $current->events()->create(['status' => 'Livré', 'description' => 'Livraison enregistrée par le livreur.', 'actor_id' => $request->user()->id, 'occurred_at' => $now]);
        });
        app(DeliveryProofSender::class)->send($shipment->fresh());

        return back()->with('success', 'Livraison enregistrée.');
    }

    public function logout(Request $request)
    {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('driver.login');
    }
}

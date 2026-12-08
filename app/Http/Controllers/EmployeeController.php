<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\DeliveryStatus;
use App\Services\StatusNotificationSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
    public function login()
    {
        return view('employee.login');
    }

    public function authenticate(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (auth()->attempt($data + ['role' => 'employee', 'is_admin' => false, 'is_active' => true])) {
            $request->session()->regenerate();

            return redirect()->route('employee.index');
        }

        return back()->withErrors(['email' => 'Identifiants incorrects.'])->onlyInput('email');
    }

    public function index()
    {
        return view('employee.index', ['shipments' => Shipment::latest()->limit(100)->get()]);
    }

    public function event(Request $request, Shipment $shipment)
    {
        $data = $request->validate(['status' => 'required|in:En préparation,Pris en charge,En transit,Tentative échouée', 'description' => 'nullable|string|max:255']);
        DB::transaction(function () use ($shipment, $data, $request) {
            $current = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            DeliveryStatus::ensureAllowed($current->status, $data['status']);
            $current->update(['status' => $data['status'], 'route_geometry' => null, 'simulation_started_at' => null, 'simulation_duration_seconds' => null, 'estimated_arrival_at' => null]);
            $current->events()->create(['status' => $data['status'], 'description' => $data['description'] ?? null ?: 'Statut mis à jour par un employé.', 'actor_id' => $request->user()->id, 'occurred_at' => now()]);
        });
        app(StatusNotificationSender::class)->send($shipment->fresh(), $data['status']);

        return back()->with('success', 'Étape enregistrée.');
    }

    public function logout(Request $request)
    {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('employee.login');
    }
}

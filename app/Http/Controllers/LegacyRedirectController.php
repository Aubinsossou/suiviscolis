<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use Illuminate\Http\Request;

class LegacyRedirectController extends Controller
{
    public function report(Shipment $shipment)
    {
        return redirect()->route('report.create', $shipment->tracking_number, 301);
    }

    public function passwordReset(Request $request, string $token)
    {
        return redirect()->route('password.reset', ['token' => $token, 'email' => $request->query('email')], 301);
    }

    public function proof(Shipment $shipment)
    {
        return redirect()->route('tracking.proof', $shipment->tracking_number, 301);
    }
}

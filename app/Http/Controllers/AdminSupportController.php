<?php

namespace App\Http\Controllers;

use App\Models\DeliveryReport;
use App\Models\DeliveryRequest;
use Illuminate\Http\Request;

class AdminSupportController extends Controller
{
    public function requestsUpdate(Request $request, DeliveryRequest $deliveryRequest)
    {
        $data = $request->validate(['status' => 'required|in:nouveau,en_cours,accepte,refuse']);
        $deliveryRequest->update($data);

        return back()->with('success', 'Demande mise à jour.');
    }

    public function reportsUpdate(Request $request, DeliveryReport $report)
    {
        $data = $request->validate(['status' => 'required|in:nouveau,en_cours,traite']);
        $report->update($data);

        return redirect()->route('admin.index')->with('success', 'Statut du signalement mis à jour.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\ShipmentSourceRequest;
use App\Models\Partner;
use App\Models\PartnerSite;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminPartnerController extends Controller
{
    public function index()
    {
        return view('admin.partners', ['partners' => Partner::with('sites')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        Partner::create($request->validate(['name' => ['required', 'string', 'max:150', Rule::unique('partners', 'name')]]));

        return back()->with('success', 'Partenaire créé.');
    }

    public function update(Request $request, Partner $partner)
    {
        $partner->update($request->validate(['name' => ['required', 'string', 'max:150', Rule::unique('partners', 'name')->ignore($partner->id)]]));

        return back()->with('success', 'Partenaire mis à jour.');
    }

    public function storeSite(Request $request, Partner $partner)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:150', Rule::unique('partner_sites', 'name')->where('partner_id', $partner->id)], 'website' => 'nullable|url|max:255']);
        $partner->sites()->create($data);

        return back()->with('success', 'Boutique créée.');
    }

    public function updateSite(Request $request, PartnerSite $site)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:150', Rule::unique('partner_sites', 'name')->where('partner_id', $site->partner_id)->ignore($site->id)], 'website' => 'nullable|url|max:255']);
        $site->update($data);

        return back()->with('success', 'Boutique mise à jour.');
    }

    public function assign(ShipmentSourceRequest $request, Shipment $shipment)
    {
        $data = $request->validated();
        $shipment->update(['source_type' => $data['source_type'] ?? null, 'partner_id' => $data['partner_id'] ?? null, 'partner_site_id' => $data['partner_site_id'] ?? null]);

        return back()->with('success','Rattachement du colis enregistré.');
    }
}

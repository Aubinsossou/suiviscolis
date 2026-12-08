<?php

namespace App\Http\Controllers;

use App\Models\ContactRequest;
use App\Models\Shipment;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function form()
    {
        return view('contact.form', ['professional' => false, 'professionalContact' => false]);
    }

    public function professional()
    {
        return view('contact.form', ['professional' => true, 'professionalContact' => false]);
    }

    public function business()
    {
        return view('contact.form', ['professional' => false, 'professionalContact' => true]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['type' => 'required|in:contact,professionnel,contact_professionnel', 'name' => 'required|string|max:150', 'email' => 'required|email|max:255', 'phone' => 'required|string|max:40', 'company' => 'required_if:type,professionnel,contact_professionnel|nullable|string|max:150', 'subject' => 'required|string|max:150', 'message' => 'required|string|min:10|max:3000', 'privacy' => 'accepted']);
        unset($data['privacy']);
        ContactRequest::create($data);

        return redirect()->route($data['type'] === 'professionnel' ? 'contact.professional' : ($data['type'] === 'contact_professionnel' ? 'contact.business' : 'contact.form'))->with('contact_success', 'Ihre Anfrage wurde gespeichert. Unser Team kann Sie unter den angegebenen Kontaktdaten erreichen.');
    }

    public function reportCreate(Shipment $shipment)
    {
        return view('report', compact('shipment'));
    }

    public function reportStore(Request $request, Shipment $shipment)
    {
        $data = $request->validate(['email' => 'required|email|max:255', 'message' => 'required|string|min:10|max:2000']);
        $shipment->reports()->create($data);

        return redirect()->route('tracking', ['sendungsnummer' => $shipment->tracking_number])->with('report_success', 'Ihre Meldung wurde gespeichert. Unser Team kann Sie unter der angegebenen Adresse kontaktieren.');
    }
}

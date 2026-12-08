<?php

namespace App\Http\Controllers;

use App\Models\ContactRequest;
use Illuminate\Http\Request;

class AdminContactController extends Controller
{
    public function contacts()
    {
        return view('admin.contacts', ['contacts' => ContactRequest::latest()->paginate(30)]);
    }

    public function contactsStatus(Request $request, ContactRequest $contact)
    {
        $data = $request->validate(['status' => 'required|in:nouveau,en_cours,traite']);
        $contact->update($data);

        return back()->with('success', 'Statut mis à jour.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class AdminStaffController extends Controller
{
    public function staffActivation(Request $request, User $staff)
    {
        abort_unless(! $staff->is_admin && in_array($staff->role, ['driver', 'employee'], true), 404);
        $data = $request->validate(['is_active' => 'required|boolean']);
        $staff->forceFill(['is_active' => (bool) $data['is_active']])->save();

        return back()->with('success', 'État du compte de l’équipe mis à jour.');
    }

    public function staffStore(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:255|unique:users,email', 'password' => 'required|string|min:12|confirmed', 'role' => 'required|in:driver,employee']);
        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->role = $data['role'];
        $user->is_admin = false;
        $user->save();

        return back()->with('success', 'Compte de l’équipe créé.');
    }
}

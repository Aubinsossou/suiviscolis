<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\ShippingRequest;
use App\Models\User;
use App\Services\AdminActivityNotifier;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class CustomerAccountController extends Controller
{
    public function register()
    {
        return view('account.register');
    }

    public function storeRegistration(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:255|unique:users,email', 'password' => 'required|string|min:12|confirmed']);
        $user = User::create($data);
        auth()->login($user);
        $request->session()->regenerate();
        app(AdminActivityNotifier::class)->customerRegistered($user);
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route($request->session()->pull('customer.shipping_intended') ? 'shipping.form' : 'account.index')->with('notice', 'Ihr Konto wurde erstellt. Bitte bestätigen Sie Ihre E-Mail-Adresse. Falls die Nachricht nicht ankommt, fordern Sie einen neuen Link an.');
    }

    public function login()
    {
        return view('account.login');
    }

    public function authenticate(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (auth()->attempt($credentials + ['is_admin' => false, 'role' => 'customer', 'is_active' => true])) {
            $request->session()->regenerate();

            return redirect()->route($request->session()->pull('customer.shipping_intended') ? 'shipping.form' : 'account.index');
        }

        return back()->withErrors(['email' => 'Ungültige Anmeldedaten.'])->onlyInput('email');
    }

    public function passwordRequest()
    {
        return view('account.forgot-password');
    }

    public function passwordEmail(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:255']);
        if (User::where('email', $data['email'])->where('role', 'customer')->where('is_admin', false)->exists()) {
            try {
                Password::sendResetLink($data);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('notice', 'Wenn ein Kundenkonto mit dieser Adresse besteht, wird ein Link zum Zurücksetzen des Passworts gesendet.');
    }

    public function passwordReset(Request $request, string $token)
    {
        return view('account.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function passwordUpdate(Request $request)
    {
        $data = $request->validate(['token' => 'required|string', 'email' => 'required|email', 'password' => 'required|string|min:12|confirmed']);
        if (! User::where('email', $data['email'])->where('role', 'customer')->where('is_admin', false)->exists()) {
            return back()->withErrors(['email' => 'Der Link ist ungültig oder abgelaufen.']);
        }
        $result = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });
        if ($result === Password::PASSWORD_RESET) {
            return redirect()->route('account.login')->with('notice', 'Ihr Passwort wurde zurückgesetzt.');
        }

        return back()->withErrors(['email' => 'Der Link ist ungültig oder abgelaufen.']);
    }

    public function verificationVerify(EmailVerificationRequest $request)
    {
        $request->fulfill();

        return redirect()->route('account.index')->with('notice', 'Ihre E-Mail-Adresse wurde bestätigt.');
    }

    public function verificationSend(Request $request)
    {
        if (! auth()->check()) {
            return redirect()->route('account.login');
        }
        if (! $request->user()->hasVerifiedEmail()) {
            try {
                $request->user()->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                report($e);

                return back()->withErrors(['email' => 'Der Versand konnte nicht bestätigt werden. Bitte überprüfen Sie die E-Mail-Konfiguration.']);
            }
        }

        return back()->with('notice', 'Falls erforderlich, wurde eine Bestätigungsnachricht angefordert.');
    }

    public function index(Request $request)
    {
        if (! auth()->check()) {
            return redirect()->route('account.login');
        }
        $user = $request->user();
        $shippingRequests = $user->role === 'customer' && ! $user->is_admin ? ShippingRequest::where('user_id', $user->id)->with('shipment')->latest()->get() : collect();
        $shipments = $user->role === 'customer' && ! $user->is_admin && $user->hasVerifiedEmail() ? Shipment::where('recipient_email', $user->email)->latest()->get() : collect();

        return view('account.index', compact('shipments', 'shippingRequests'));
    }

    public function logout(Request $request)
    {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}

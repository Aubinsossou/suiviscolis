<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShippingQuoteRequest;
use App\Models\ShippingRate;
use App\Models\ShippingRequest;
use App\Services\AdminActivityNotifier;
use App\Services\ShippingRateCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerShippingController extends Controller
{
    public function form()
    {
        return view('shipping.form', ['rates' => ShippingRate::where('active', true)->orderBy('price_cents')->get()]);
    }

    public function quote(StoreShippingQuoteRequest $request, ShippingRateCalculator $calculator)
    {
        $data = $request->validated();
        $data['sender_country'] = strtoupper($data['sender_country']);
        $data['recipient_country'] = strtoupper($data['recipient_country']);
        $rate = $calculator->find($data);
        if (! $rate) {
            return back()->withInput()->withErrors(['rate' => 'Für dieses Land, Gewicht und diese Abmessungen ist kein Tarif verfügbar.']);
        }
        $request->session()->put('shipping_quote', ['user_id' => $request->user()->id, 'data' => $data, 'rate_id' => $rate->id, 'price_cents' => $rate->price_cents, 'tax_type' => $rate->tax_type, 'token' => (string) Str::uuid(), 'expires' => now()->addMinutes(30)->timestamp]);

        return redirect()->route('shipping.review');
    }

    public function review(Request $request)
    {
        $quote = $request->session()->get('shipping_quote');
        if (! $quote || $quote['user_id'] !== $request->user()->id || $quote['expires'] <= now()->timestamp) {
            return redirect()->route('shipping.form')->withErrors(['rate' => 'Ihr Angebot ist abgelaufen. Bitte beginnen Sie erneut.']);
        }

        return view('shipping.review', compact('quote'));
    }

    public function confirm(Request $request, ShippingRateCalculator $calculator)
    {
        $quote = $request->session()->get('shipping_quote');
        if (! $quote || $quote['user_id'] !== $request->user()->id || $quote['expires'] <= now()->timestamp) {
            return redirect()->route('shipping.form')->withErrors(['rate' => 'Ihr Angebot ist abgelaufen. Bitte beginnen Sie erneut.']);
        }
        foreach (['sender_phone', 'recipient_email', 'recipient_phone', 'notes'] as $field) {
            if (empty(trim((string) ($quote['data'][$field] ?? '')))) {
                $request->session()->forget('shipping_quote');

                return redirect()->route('shipping.form')->withInput($quote['data'])->withErrors([$field => 'Dieses Feld ist erforderlich. Bitte vervollständigen Sie Ihre Anfrage.']);
            }
        }
        $order = DB::transaction(function () use ($calculator, $quote, $request) {
            $rate = $calculator->find($quote['data'], true);
            if (! $rate || $rate->id !== $quote['rate_id'] || $rate->price_cents !== $quote['price_cents'] || $rate->tax_type !== $quote['tax_type']) {
                return null;
            }

            return ShippingRequest::firstOrCreate(['quote_token' => $quote['token'], 'user_id' => $request->user()->id], $quote['data'] + ['reference' => 'EXP-'.strtoupper(bin2hex(random_bytes(8))), 'rate_id' => $rate->id, 'price_cents' => $rate->price_cents, 'tax_type' => $rate->tax_type, 'rate_name' => $rate->name, 'status' => 'nouvelle']);
        });
        if (! $order) {
            $request->session()->forget('shipping_quote');

            return redirect()->route('shipping.form')->withInput($quote['data'])->withErrors(['rate' => 'Der Tarif hat sich geändert oder ist nicht mehr verfügbar. Bitte berechnen Sie den Preis erneut.']);
        }
        $request->session()->forget('shipping_quote');

        if ($order->wasRecentlyCreated) {
            app(AdminActivityNotifier::class)->shippingRequested($order);
        }

        return redirect()->route('shipping.confirmation')->with('shipping_reference', $order->reference);
    }

    public function document(Request $request, ShippingRequest $shippingRequest)
    {
        abort_unless($shippingRequest->user_id === $request->user()->id, 403);

        return response()->view('shipping.document', ['order' => $shippingRequest])->header('Cache-Control', 'private, no-store');
    }

    public function confirmation(Request $request)
    {
        $reference = $request->session()->get('shipping_reference');
        if (! $reference) {
            return redirect()->route('shipping.form');
        }

        return view('shipping.confirmation', compact('reference'));
    }
}

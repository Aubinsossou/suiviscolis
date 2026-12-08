<?php

namespace App\Services;

use App\Mail\AdminCustomerRegistered;
use App\Mail\AdminRouteStarted;
use App\Mail\AdminShippingRequested;
use App\Models\Shipment;
use App\Models\ShippingRequest;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class AdminActivityNotifier
{
    public function customerRegistered(User $user): void
    {
        $this->send(new AdminCustomerRegistered($user));
    }

    public function shippingRequested(ShippingRequest $order): void
    {
        $this->send(new AdminShippingRequested($order));
    }

    public function routeStarted(Shipment $shipment): void
    {
        $this->send(new AdminRouteStarted($shipment));
    }

    private function send(Mailable $message): void
    {
        $address = config('mail.delivery_admin_address');
        if (! is_string($address) || ! filter_var($address, FILTER_VALIDATE_EMAIL)) {
            report(new \RuntimeException('Administrative notification email address is not configured.'));

            return;
        }

        try {
            Mail::to($address)->send($message);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}

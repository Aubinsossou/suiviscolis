<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAdminShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->is_admin && $this->user()?->is_active);
    }

    public function rules(): array
    {
        return [
            'parcel_name' => 'required|string|max:150',
            'recipient_email' => 'nullable|email|max:255|required_if:send_email,1',
            'send_email' => 'nullable|boolean',
            'postal_code' => 'nullable|string|min:2|max:20|regex:/^[\pL\pN][\pL\pN\s-]*$/u',
            'pickup_date' => 'nullable|date',
            'delivery_min_days' => 'required|integer|min:1|max:365',
            'delivery_max_days' => 'required|integer|gte:delivery_min_days|max:365',
            'tracking_number' => 'nullable|string|max:80|regex:/^[A-Za-z0-9-]+$/|unique:shipments,tracking_number',
            'carrier' => 'required|string|max:100',
            'destination' => 'required|string|max:255',
            'estimated_delivery' => 'nullable|date',
            'route_token' => 'required|uuid',
            'delivery_minutes' => 'required|integer|min:1|max:525600',
        ];
    }
}

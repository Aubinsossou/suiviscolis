<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreShippingQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role === 'customer' && ! $this->user()->is_admin && $this->user()->is_active;
    }

    public function rules(): array
    {
        return [
            'sender_name' => 'required|string|max:150',
            'sender_email' => 'required|email|max:255',
            'sender_phone' => 'required|string|max:40',
            'sender_address' => 'required|string|max:255',
            'sender_postal_code' => 'required|string|max:20',
            'sender_city' => 'required|string|max:100',
            'sender_country' => 'required|string|size:2|regex:/^[A-Za-z]{2}$/',
            'recipient_name' => 'required|string|max:150',
            'recipient_email' => 'required|email|max:255',
            'recipient_phone' => 'required|string|max:40',
            'recipient_address' => 'required|string|max:255',
            'recipient_postal_code' => 'required|string|min:2|max:20|regex:/^[\pL\pN][\pL\pN\s-]*$/u',
            'recipient_city' => 'required|string|max:100',
            'recipient_country' => 'required|string|size:2|regex:/^[A-Za-z]{2}$/',
            'contents' => 'required|string|max:255',
            'weight_kg' => 'required|numeric|between:0.01,999999.99|decimal:0,2',
            'length_cm' => 'required|numeric|between:0.01,999999.99|decimal:0,2',
            'width_cm' => 'required|numeric|between:0.01,999999.99|decimal:0,2',
            'height_cm' => 'required|numeric|between:0.01,999999.99|decimal:0,2',
            'notes' => 'required|string|max:1000',
        ];
    }
}

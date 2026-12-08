<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveShippingRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->is_admin && $this->user()?->is_active);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'origin_country' => 'required|string|size:2|regex:/^[A-Za-z]{2}$/',
            'destination_country' => 'required|string|size:2|regex:/^[A-Za-z]{2}$/',
            'min_weight_kg' => 'required|numeric|between:0.01,999999.99|decimal:0,2',
            'max_weight_kg' => 'required|numeric|gte:min_weight_kg|between:0.01,999999.99|decimal:0,2',
            'max_length_cm' => 'required|numeric|between:0.01,999999.99|decimal:0,2',
            'max_width_cm' => 'required|numeric|between:0.01,999999.99|decimal:0,2',
            'max_height_cm' => 'required|numeric|between:0.01,999999.99|decimal:0,2',
            'price_eur' => 'required|numeric|between:0.01,999999.99|decimal:0,2',
            'tax_type' => 'required|in:HT,TTC',
        ];
    }

    public function rateAttributes(): array
    {
        $data = $this->validated();
        $data['origin_country'] = strtoupper($data['origin_country']);
        $data['destination_country'] = strtoupper($data['destination_country']);
        $data['price_cents'] = (int) round($data['price_eur'] * 100);
        unset($data['price_eur']);

        return $data;
    }
}

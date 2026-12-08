<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShipmentSourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->is_admin && $this->user()?->is_active);
    }

    public function rules(): array
    {
        return [
            'source_type' => ['nullable', Rule::in(['individual', 'partner'])],
            'partner_id' => ['nullable', 'required_if:source_type,partner', 'prohibited_unless:source_type,partner', 'integer', Rule::exists('partners', 'id')],
            'partner_site_id' => ['nullable', 'prohibited_unless:source_type,partner', 'integer', Rule::exists('partner_sites', 'id')->where('partner_id', $this->input('partner_id'))],
        ];
    }
}

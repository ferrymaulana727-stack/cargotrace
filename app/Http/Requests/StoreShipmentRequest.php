<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreShipmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Authorization is handled via ShipmentPolicy.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'scenario_config_id'     => ['required', 'integer', 'exists:scenario_configs,id'],
            'customer_id'            => ['required', 'integer', \Illuminate\Validation\Rule::exists('users', 'id')->where('role', 'customer')],
            'carrier_id'             => ['required', 'integer', 'exists:carriers,id'],
            'origin_location_id'     => ['required', 'integer', 'exists:locations,id'],
            'destination_location_id'=> ['required', 'integer', 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type'             => ['required', 'string', 'max:100'],
            'weight_kg'              => ['required', 'numeric', 'min:0.01'],
            'volume_cbm'             => ['nullable', 'numeric', 'min:0'],
            'expected_departure'     => ['required', 'date'],
            'expected_arrival'       => ['required', 'date', 'after:expected_departure'],
            'estimated_arrival'      => ['nullable', 'date'],
            'notes'                  => ['nullable', 'string', 'max:1000'],
            'items'                  => ['required', 'array', 'min:1'],
            'items.*.item_name'      => ['nullable', 'string', 'max:255'],
            'items.*.description'    => ['required', 'string', 'max:255'],
            'items.*.quantity'       => ['required', 'integer', 'min:1'],
            'items.*.weight_kg'      => ['required', 'numeric', 'min:0.01'],
            'items.*.volume_cbm'     => ['nullable', 'numeric', 'min:0'],
            'items.*.hs_code'        => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'destination_location_id.different' => 'Destination location must differ from origin location.',
            'expected_arrival.after'            => 'Expected arrival must be after expected departure.',
        ];
    }
}

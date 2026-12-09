<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateShipmentRequest extends FormRequest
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
            'status' => ['sometimes', 'string', 'in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,DELIVERED'],
            'carrier_id'             => ['sometimes', 'integer', 'exists:carriers,id'],
            'origin_location_id'     => ['sometimes', 'integer', 'exists:locations,id'],
            'destination_location_id'=> ['sometimes', 'integer', 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type'             => ['sometimes', 'string', 'max:100'],
            'weight_kg'              => ['sometimes', 'numeric', 'min:0.01'],
            'volume_cbm'             => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'expected_departure'     => ['sometimes', 'date'],
            'expected_arrival'       => ['sometimes', 'date'],
            'estimated_arrival'      => ['sometimes', 'nullable', 'date'],
            'notes'                  => ['sometimes', 'nullable', 'string', 'max:1000'],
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

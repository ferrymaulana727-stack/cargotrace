<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTrackingEventRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Authorization is handled via ShipmentPolicy (addTracking).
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
            'location_id'   => ['nullable', 'integer', 'exists:locations,id'],
            'status'        => ['required', 'string', 'in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,DELIVERED'],
            'event_type'    => ['nullable', 'string', 'max:100'],
            'description'   => ['required', 'string', 'max:500'],
            'occurred_at'   => ['required', 'date', 'before_or_equal:now'],
            'latitude'      => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude'     => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'notes'         => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'occurred_at.before_or_equal' => 'Tracking event occurred_at cannot be in the future.',
            'status.in'                   => 'Invalid tracking status provided.',
        ];
    }
}

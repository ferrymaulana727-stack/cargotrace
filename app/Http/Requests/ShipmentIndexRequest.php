<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ShipmentIndexRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => 'nullable|in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,DELIVERED',
            'carrier_id' => 'nullable|integer|min:1',
            'scenario_config_id' => 'nullable|integer|min:1',
            'origin_location_id' => 'nullable|integer|min:1',
            'destination_location_id' => 'nullable|integer|min:1',
            'is_delayed' => 'nullable|in:0,1,true,false',
            'search' => 'nullable|string|max:100',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => ['nullable', 'date_format:Y-m-d', \Illuminate\Validation\Rule::when($this->filled('date_from'), 'after_or_equal:date_from')],
            'sort_by' => 'nullable|in:created_at,shipment_number,expected_departure,expected_arrival,status',
            'sort_dir' => 'nullable|in:asc,desc',
            'per_page' => 'nullable|integer|between:1,100',
        ];
    }
}

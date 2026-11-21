<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreExceptionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Authorization is handled via ShipmentPolicy (manageException).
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
            'exception_type'  => ['required', 'string', 'in:CUSTOMS_HOLD,WEATHER_DELAY,PORT_CONGESTION,DAMAGED,MISROUTED,DOCUMENTATION_ISSUE'],
            'severity'        => ['required', 'string', 'in:LOW,MEDIUM,HIGH'],
            'status'          => ['nullable', 'string', 'in:OPEN,INVESTIGATING,RESOLVED'],
            'description'     => ['required', 'string', 'max:1000'],
            'detected_at'     => ['nullable', 'date'],
            'reported_at'     => ['nullable', 'date'],
            'resolution_notes'=> ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'severity.in'              => 'Severity must be one of: LOW, MEDIUM, HIGH, CRITICAL.',
            'reported_at.before_or_equal' => 'Reported date cannot be in the future.',
        ];
    }
}

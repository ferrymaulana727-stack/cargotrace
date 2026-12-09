<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateExceptionRequest extends FormRequest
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
            'exception_type'   => ['sometimes', 'string', 'in:CUSTOMS_HOLD,WEATHER_DELAY,PORT_CONGESTION,DAMAGED,MISROUTED,DOCUMENTATION_ISSUE'],
            'severity'         => ['sometimes', 'string', 'in:LOW,MEDIUM,HIGH'],
            'status'           => ['sometimes', 'string', 'in:OPEN,INVESTIGATING,RESOLVED'],
            'description'      => ['sometimes', 'string', 'max:1000'],
            'resolution_notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'resolved_at'      => ['sometimes', 'nullable', 'date', 'before_or_equal:now'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'severity.in'               => 'Severity must be one of: LOW, MEDIUM, HIGH.',
            'reported_at.before_or_equal'  => 'Reported date cannot be in the future.',
            'resolved_at.before_or_equal'  => 'Resolution date cannot be in the future.',
        ];
    }
}

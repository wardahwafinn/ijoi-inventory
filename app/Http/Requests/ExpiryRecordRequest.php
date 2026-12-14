<?php

namespace App\Http\Requests;

use App\Models\ExpiryRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for creating and updating expiry records.
 * Messages match the Figma "Validation errors" screen.
 */
class ExpiryRecordRequest extends FormRequest
{
    /** Anyone logged in can add a batch; only the manager can change one (ExpiryRecordPolicy). */
    public function authorize(): bool
    {
        $record = $this->route('record');

        return $record
            ? $this->user()->can('update', $record)
            : $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'batch_number' => strtoupper(trim((string) $this->batch_number)),
        ]);
    }

    public function rules(): array
    {
        $record = $this->route('record');

        return [
            'ingredient_id' => ['required', 'integer', 'exists:ingredients,id'],
            'batch_number' => ['required', 'string', 'max:30', Rule::unique('expiry_records', 'batch_number')->ignore($record)],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'unit' => ['required', Rule::in(ExpiryRecord::UNITS)],
            'received_date' => ['required', 'date', 'before_or_equal:today'],
            'expiry_date' => ['required', 'date', 'after_or_equal:received_date'],
            'storage_location' => ['required', Rule::in(ExpiryRecord::STORAGE_LOCATIONS)],
            // Only shown on the edit form; new records always start as "active".
            'inventory_status' => [$record ? 'required' : 'sometimes', Rule::in(array_keys(ExpiryRecord::INVENTORY_STATUSES))],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'ingredient_id.required' => 'Please choose a product.',
            'batch_number.unique' => 'Batch number already exists.',
            'quantity.gt' => 'Quantity must be greater than 0.',
            'expiry_date.required' => 'Enter an expiry date.',
            'received_date.before_or_equal' => 'Received date cannot be in the future.',
            'expiry_date.after_or_equal' => 'Expiry date cannot be earlier than received date.',
        ];
    }

    public function attributes(): array
    {
        return ['ingredient_id' => 'product'];
    }
}

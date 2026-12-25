<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BillingCalendarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('billings.view') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'period' => $this->input('period', now('Asia/Jakarta')->format('Y-m')),
        ]);
    }

    public function rules(): array
    {
        return [
            'period' => ['required', 'date_format:Y-m'],
            'region_id' => ['nullable', 'integer', 'exists:regions,id'],
            'status' => ['nullable', Rule::in(['PAID', 'UNPAID', 'PARTIAL', 'OVERDUE'])],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}

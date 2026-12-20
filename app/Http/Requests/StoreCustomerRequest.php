<?php

namespace App\Http\Requests;

use App\Enums\CustomerStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'region_id' => ['required', 'integer', 'exists:regions,id'],
            'package_id' => [
                'required',
                'integer',
                Rule::exists('packages', 'id')->where('is_active', true),
            ],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'nik' => ['nullable', 'string', 'max:50'],
            'network_identifier' => ['nullable', 'string', 'max:100'],
            'billing_day' => ['required', 'integer', 'between:1,31'],
            'started_at' => ['required', 'date'],
            'ended_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'status' => ['sometimes', Rule::enum(CustomerStatus::class)],
        ];
    }
}

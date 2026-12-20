<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRegionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('regions.manage') ?? false;
    }

    public function rules(): array
    {
        $regionId = $this->route('region')?->id ?? $this->route('region');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('regions', 'name')->ignore($regionId)],
        ];
    }
}

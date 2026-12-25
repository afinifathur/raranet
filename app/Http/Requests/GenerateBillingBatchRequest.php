<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateBillingBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $maxPeriod = now()->addYear()->format('Y-m');

        return [
            'period' => ['required', 'date_format:Y-m', 'after_or_equal:2020-01', "before_or_equal:{$maxPeriod}"],
        ];
    }

    public function messages(): array
    {
        return [
            'period.required' => 'Periode tagihan wajib dipilih.',
            'period.date_format' => 'Format periode tagihan harus YYYY-MM.',
            'period.after_or_equal' => 'Periode tagihan minimal tahun 2020.',
            'period.before_or_equal' => 'Periode tagihan melebihi batas maksimal yang diizinkan.',
        ];
    }
}

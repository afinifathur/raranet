<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('reports.view') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $tab = $this->input('tab', 'receipts');
        $mode = $this->input('mode');

        // Backward compatibility for legacy ?tab=monthly|daily|region links
        if (in_array($tab, ['monthly', 'daily', 'region'], true)) {
            $mode = $tab;
            $tab = 'receipts';
        }

        $defaults = [
            'tab' => $tab,
            'mode' => $mode ?? ($tab === 'receipts' ? 'daily' : null),
            'year' => $this->input('year', now('Asia/Jakarta')->year),
            'date_from' => $this->input('date_from', $this->input('daily_start', $this->input('region_start', now('Asia/Jakarta')->startOfMonth()->toDateString()))),
            'date_to' => $this->input('date_to', $this->input('daily_end', $this->input('region_end', now('Asia/Jakarta')->endOfMonth()->toDateString()))),
            'receivables_scope' => $this->input('receivables_scope', 'all'),
            'period' => $this->input('period', now('Asia/Jakarta')->format('Y-m')),
            'status' => $this->input('status', 'OPEN'),
        ];

        $this->merge($defaults);
    }

    public function rules(): array
    {
        $maxYear = now('Asia/Jakarta')->year + 1;

        return [
            'tab' => ['required', Rule::in(['receipts', 'receivables', 'collection'])],
            'mode' => ['nullable', Rule::in(['monthly', 'daily', 'region'])],
            'year' => ['required', 'integer', 'min:2020', "max:{$maxYear}"],
            'date_from' => ['required', 'date_format:Y-m-d'],
            'date_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'receivables_scope' => ['required', Rule::in(['all', 'period'])],
            'period' => ['nullable', 'date_format:Y-m'],
            'region_id' => ['nullable', 'integer', 'exists:regions,id'],
            'status' => ['nullable', Rule::in(['OPEN', 'UNPAID', 'PARTIAL', 'OVERDUE'])],
        ];
    }

    public function messages(): array
    {
        return [
            'date_from.date_format' => 'Tanggal awal harus berformat YYYY-MM-DD.',
            'date_to.date_format' => 'Tanggal akhir harus berformat YYYY-MM-DD.',
            'date_to.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.',
            'period.date_format' => 'Format periode harus YYYY-MM.',
            'region_id.exists' => 'Wilayah yang dipilih tidak ditemukan.',
        ];
    }
}

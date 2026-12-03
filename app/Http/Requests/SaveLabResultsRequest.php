<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveLabResultsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        if (!$this->routeIs('staff.lab.results')) {
            return [];
        }
        return [
            'results.required' => 'يرجى إدخال بنود الفحص.',
            'results.*.test_item.in' => 'بند الفحص غير معتمد في الإعدادات.',
            'results.*.test_item.distinct' => 'لا يمكن تكرار بند الفحص.',
            'results.*.result.in' => 'اختر نتيجة إيجابية أو سلبية.',
            'results.*.unit.max' => 'الوحدة لا يمكن أن تتجاوز 50 حرفاً.',
        ];
    }

    public function rules(): array
    {
        $items = config('laboratory.test_items');

        return [
            'results' => ['required', 'array', 'min:1', 'max:'.count($items)],
            'results.*' => 'array',
            'results.*.test_item' => [count($items) === 1 ? 'nullable' : 'required', 'string', 'distinct', Rule::in($items)],
            'results.*.unit' => 'nullable|string|max:50',
            'results.*.result' => 'nullable|in:positive,negative',
        ];
    }
}

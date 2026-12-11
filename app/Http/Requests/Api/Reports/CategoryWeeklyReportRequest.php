<?php

namespace App\Http\Requests\Api\Reports;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class CategoryWeeklyReportRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'category_ids' => ['required', 'array', 'min:1', 'max:20'],
            'category_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('categories', 'id')->where('user_id', auth()->id()),
            ],
        ];
    }
}

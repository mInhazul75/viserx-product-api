<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\DTOs\Product\ProductFilterData;
use Illuminate\Foundation\Http\FormRequest;

class IndexProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'sort_by' => ['nullable', 'string', 'in:price,created_at'],
            'sort_direction' => ['nullable', 'string', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toDto(): ProductFilterData
    {
        return ProductFilterData::fromArray($this->validated());
    }
}

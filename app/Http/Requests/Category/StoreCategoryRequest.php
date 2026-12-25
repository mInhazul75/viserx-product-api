<?php

declare(strict_types=1);

namespace App\Http\Requests\Category;

use App\DTOs\Category\CategoryData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class StoreCategoryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:255', $this->uniqueName()],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function toDto(): CategoryData
    {
        return CategoryData::fromArray($this->validated());
    }

    protected function uniqueName(): Unique
    {
        return Rule::unique('categories', 'name');
    }
}

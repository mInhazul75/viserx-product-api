<?php

declare(strict_types=1);

namespace App\Http\Requests\Category;

use Illuminate\Validation\Rules\Unique;

class UpdateCategoryRequest extends StoreCategoryRequest
{
    protected function uniqueName(): Unique
    {
        return parent::uniqueName()->ignore((int) $this->route('id'));
    }
}

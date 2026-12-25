<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\Models\ProductImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreProductImagesRequest extends FormRequest
{
    public const MAX_IMAGES = 8;

    public const FILE_RULES = ['bail', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];

    public function rules(): array
    {
        return [
            'images' => ['required', 'array'],
            'images.*' => self::FILE_RULES,
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $oldImages = ProductImage::where('product_id', $this->route('id'))->count();

                if ($oldImages + count($this->images()) > self::MAX_IMAGES) {
                    $validator->errors()->add('images', 'A product can have at most ' . self::MAX_IMAGES . ' images.');
                }
            },
        ];
    }

    public function images(): array
    {
        return array_values($this->file('images') ?? []);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\Product\ProductRequest;
use App\Http\Requests\Product\StoreProductImagesRequest;
use App\Models\ProductImage;
use Illuminate\Validation\Validator;

class SaveProductRequest extends ProductRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'images' => ['nullable', 'array'],
            'images.*' => StoreProductImagesRequest::FILE_RULES,
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
        ]);
    }

    public function after(): array
    {
        return array_merge(parent::after(), [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $oldImages = ProductImage::where('product_id', $this->route('id'))
                    ->whereNotIn('id', $this->removedImageIds())
                    ->count();

                if ($oldImages + count($this->images()) > StoreProductImagesRequest::MAX_IMAGES) {
                    $validator->errors()->add(
                        'images',
                        'A product can have at most ' . StoreProductImagesRequest::MAX_IMAGES . ' images.',
                    );
                }
            },
        ]);
    }

    public function images(): array
    {
        return array_values($this->file('images') ?? []);
    }

    public function removedImageIds(): array
    {
        return array_map('intval', array_values($this->input('remove_images') ?? []));
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use App\DTOs\Product\ProductData;
use App\Models\ProductVariant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

abstract class ProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'bail',
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/D',
                Rule::unique('products', 'slug')->ignore((int) $this->route('id')),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'category_id' => ['bail', 'required', 'integer', 'exists:categories,id'],
            'stock' => ['bail', 'sometimes', 'required', 'integer', 'between:0,1000000'],
            'variants' => ['nullable', 'array', 'max:100'],
            'variants.*' => ['array'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.name' => ['bail', 'required', 'string', 'max:255'],
            'variants.*.sku' => ['bail', 'nullable', 'string', 'max:100'],
            'variants.*.price' => ['bail', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'variants.*.stock' => ['bail', 'required', 'integer', 'between:0,1000000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'variants.*.id' => 'variant id',
            'variants.*.name' => 'variant name',
            'variants.*.sku' => 'variant SKU',
            'variants.*.price' => 'variant price',
            'variants.*.stock' => 'variant stock',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isEmpty()) {
                    $this->checkVariants($validator);
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'The slug may only contain lowercase letters, numbers and single hyphens.',
            'price.min' => 'The price field must be greater than or equal to 0.',
        ];
    }

    public function toDto(): ProductData
    {
        return ProductData::fromArray($this->validated());
    }

    private function checkVariants(Validator $validator): void
    {
        $productId = (int) $this->route('id');
        $productVariantIds = ProductVariant::where('product_id', $productId)->pluck('id')->all();

        $ids = [];
        $names = [];
        $skus = [];

        foreach ($this->input('variants') ?? [] as $index => $variant) {
            $name = Str::lower($variant['name']);

            if (in_array($name, $names, true)) {
                $validator->errors()->add("variants.{$index}.name", 'The variant name is used more than once.');
            }

            $names[] = $name;

            if (isset($variant['id'])) {
                $id = (int) $variant['id'];

                if (! in_array($id, $productVariantIds, true)) {
                    $validator->errors()->add("variants.{$index}.id", 'The variant does not belong to this product.');
                }

                if (in_array($id, $ids, true)) {
                    $validator->errors()->add("variants.{$index}.id", 'The variant id is used more than once.');
                }

                $ids[] = $id;
            }

            if (isset($variant['sku'])) {
                $sku = Str::lower($variant['sku']);

                if (in_array($sku, $skus, true)) {
                    $validator->errors()->add("variants.{$index}.sku", 'The variant SKU is used more than once.');
                }

                // this product's own SKUs get replaced on save, so only check other products
                $taken = ProductVariant::where('product_id', '!=', $productId)
                    ->where('sku', $variant['sku'])
                    ->exists();

                if ($taken) {
                    $validator->errors()->add("variants.{$index}.sku", 'The variant SKU has already been taken.');
                }

                $skus[] = $sku;
            }
        }
    }
}

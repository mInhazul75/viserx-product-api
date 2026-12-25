<div class="variant" data-index="{{ $index }}">
    <input type="hidden" name="variants[{{ $index }}][id]" value="{{ $variant['id'] ?? '' }}">
    <label>Name <input name="variants[{{ $index }}][name]" value="{{ $variant['name'] ?? '' }}" maxlength="255" required></label>
    <label>SKU <input name="variants[{{ $index }}][sku]" value="{{ $variant['sku'] ?? '' }}" maxlength="100"></label>
    <label>Price <input type="number" name="variants[{{ $index }}][price]" value="{{ $variant['price'] ?? '' }}" min="0" max="9999999999.99" step="0.01"></label>
    <label>Stock <input type="number" name="variants[{{ $index }}][stock]" value="{{ $variant['stock'] ?? 0 }}" min="0" max="1000000" step="1" required></label>
    <button type="button" class="link danger" data-remove-variant>Remove</button>
    @foreach (['id', 'name', 'sku', 'price', 'stock'] as $field)
        @include('admin.partials.error', ['field' => "variants.{$index}.{$field}"])
    @endforeach
</div>

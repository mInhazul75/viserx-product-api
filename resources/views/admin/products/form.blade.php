@extends('admin.layout')
@section('title', $product ? 'Edit product' : 'Add product')
@section('content')
    <form method="POST" action="{{ $product ? route('admin.products.update', $product->id) : route('admin.products.store') }}" class="card form wide" enctype="multipart/form-data">
        @csrf
        @if ($product)
            @method('PUT')
        @endif
        <h1>{{ $product ? 'Edit product' : 'Add product' }}</h1>

        <label for="name">Name</label>
        <input id="name" name="name" value="{{ old('name', $product?->name) }}" maxlength="255" required autofocus>
        @include('admin.partials.error', ['field' => 'name'])

        @if ($product)
            <label for="slug">Slug</label>
            <input id="slug" name="slug" value="{{ old('slug', $product->slug) }}" maxlength="255">
            <p class="muted">Used in the product link. Changing it breaks links that were already shared.</p>
            @include('admin.partials.error', ['field' => 'slug'])
        @endif

        <label for="category_id">Category</label>
        <select id="category_id" name="category_id" required>
            <option value="">Select a category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) $category->id === (string) old('category_id', $product?->category_id))>{{ $category->name }}</option>
            @endforeach
        </select>
        @include('admin.partials.error', ['field' => 'category_id'])
        @if ($categories->isEmpty())
            <p class="muted">No categories yet. <a href="{{ route('admin.categories.create') }}">Add one first</a>.</p>
        @endif

        <label for="price">Price</label>
        <input id="price" type="number" name="price" value="{{ old('price', $product?->price) }}" min="0" max="9999999999.99" step="0.01" required>
        @include('admin.partials.error', ['field' => 'price'])

        <label for="stock">Stock</label>
        <input id="stock" type="number" name="stock" value="{{ old('stock', $product?->stock ?? 0) }}" min="0" max="1000000" step="1" required>
        <p class="muted">With variants, this is replaced by the total of their stock.</p>
        @include('admin.partials.error', ['field' => 'stock'])

        <label for="description">Description (optional)</label>
        <textarea id="description" name="description" rows="5" maxlength="5000">{{ old('description', $product?->description) }}</textarea>
        @include('admin.partials.error', ['field' => 'description'])

        <fieldset>
            <legend>Variants (optional)</legend>
            <p class="muted">For example "Red / XL". Leave a variant's price empty to use the product price.</p>
            <input type="hidden" name="variants" value="">
            @include('admin.partials.error', ['field' => 'variants'])
            <div id="variants">
                @foreach (old('variants', $product?->variants->toArray()) ?? [] as $index => $variant)
                    @include('admin.products.variant', ['index' => $index, 'variant' => $variant])
                @endforeach
            </div>
            <button type="button" class="btn secondary" id="add-variant">Add variant</button>
        </fieldset>

        <fieldset>
            <legend>Images (optional)</legend>
            @if ($product?->images->isNotEmpty())
                <div class="images">
                    @foreach ($product->images as $image)
                        <label>
                            <img src="{{ $image->url() }}" alt="Image {{ $loop->iteration }}">
                            <span><input type="checkbox" name="remove_images[]" value="{{ $image->id }}" @checked(in_array((string) $image->id, old('remove_images') ?? [], true))> Remove</span>
                        </label>
                    @endforeach
                </div>
            @endif
            <label for="images">Add images</label>
            <input id="images" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple>
            <p class="muted">JPG, PNG or WebP, up to 2 MB each, 8 images per product. The first image is the main one.</p>
            @include('admin.partials.error', ['field' => 'images'])
            @include('admin.partials.error', ['field' => 'images.*'])
        </fieldset>

        <div class="actions">
            <button class="btn">Save</button>
            <a href="{{ route('admin.products.index') }}">Cancel</a>
        </div>
    </form>

    <template id="variant-template">
        @include('admin.products.variant', ['index' => '__INDEX__', 'variant' => []])
    </template>
    <script>
        const variants = document.getElementById('variants');
        const template = document.getElementById('variant-template');
        let nextIndex = Math.max(-1, ...[...variants.children].map((row) => Number(row.dataset.index))) + 1;

        document.getElementById('add-variant').addEventListener('click', () => {
            variants.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', nextIndex++));
            variants.lastElementChild.querySelector('input:not([type=hidden])').focus();
        });
        variants.addEventListener('click', (event) => {
            if (event.target.matches('[data-remove-variant]')) {
                event.target.closest('.variant').remove();
            }
        });
    </script>
@endsection

@extends('admin.layout')
@section('title', 'Products')
@section('content')
    <div class="heading">
        <h1>Products <small>{{ $products->total() }}</small></h1>
        <a class="btn" href="{{ route('admin.products.create') }}">Add product</a>
    </div>

    <form method="GET" class="filters">
        <input type="search" name="search" value="{{ $filters->search }}" maxlength="255" placeholder="Search by name" aria-label="Search by name">
        <select name="category_id" aria-label="Category">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected($category->id === $filters->categoryId)>{{ $category->name }}</option>
            @endforeach
        </select>
        <button class="btn secondary">Filter</button>
        @if ($filters->search !== null || $filters->categoryId !== null)
            <a href="{{ route('admin.products.index') }}">Clear</a>
        @endif
    </form>

    <div class="card table">
        <table>
            <thead>
                <tr><th><span class="sr-only">Image</span></th><th>Name</th><th>Category</th><th>Added by</th><th class="number">Price</th><th class="number">Stock</th><th><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>
                            @if ($product->images->isNotEmpty())
                                <img class="thumb" src="{{ $product->images->first()->url() }}" alt="" loading="lazy">
                            @else
                                <div class="thumb"></div>
                            @endif
                        </td>
                        <td>{{ $product->name }}<div class="muted">{{ Str::limit($product->description ?? '', 80) }}</div></td>
                        <td>{{ $product->category->name }}</td>
                        <td>
                            @if ($product->user)
                                {{ $product->user->name }} ({{ $product->user->is_admin ? 'Admin' : 'User' }})
                                <div class="muted">{{ $product->user->email }}</div>
                            @else
                                <span class="muted">Unknown</span>
                            @endif
                        </td>
                        <td class="number">{{ number_format((float) $product->price, 2) }}</td>
                        <td class="number">
                            @if ($product->stock > 0)
                                {{ number_format($product->stock) }}
                            @else
                                <span class="danger">Out of stock</span>
                            @endif
                            @if ($product->variants->isNotEmpty())
                                <div class="muted">{{ $product->variants->count() }} {{ Str::plural('variant', $product->variants->count()) }}</div>
                            @endif
                        </td>
                        <td class="row-actions">
                            <a href="{{ route('admin.products.edit', $product->id) }}">Edit</a>
                            <form method="POST" action="{{ route('admin.products.destroy', $product->id) }}" onsubmit="return confirm('Delete this product?')">
                                @csrf
                                @method('DELETE')
                                <button class="link danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">No products found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $products->links('admin.partials.pagination') }}
@endsection

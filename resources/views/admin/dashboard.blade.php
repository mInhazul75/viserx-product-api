@extends('admin.layout')
@section('title', 'Dashboard')
@section('content')
    <div class="heading"><h1>Dashboard</h1></div>

    <div class="stats">
        <a class="card stat" href="{{ route('admin.products.index') }}"><span>Products</span><strong>{{ number_format($productCount) }}</strong></a>
        <a class="card stat" href="{{ route('admin.categories.index') }}"><span>Categories</span><strong>{{ number_format($categoryCount) }}</strong></a>
        <a class="card stat" href="{{ route('admin.users.index') }}"><span>Users</span><strong>{{ number_format($userCount) }}</strong></a>
    </div>

    <h2>Stock</h2>
    <div class="stats">
        <div class="card stat"><span>Total units</span><strong>{{ number_format($totalStock) }}</strong></div>
        <div class="card stat"><span>Low stock (1 to {{ $lowStockLimit }})</span><strong>{{ number_format($lowStockCount) }}</strong></div>
        <div class="card stat"><span>Out of stock</span><strong @class(['danger' => $outOfStockCount > 0])>{{ number_format($outOfStockCount) }}</strong></div>
    </div>

    <h2>Products to restock</h2>
    <div class="card table">
        <table>
            <thead>
                <tr><th>Name</th><th>Category</th><th class="number">Stock</th><th><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody>
                @forelse ($lowStockProducts as $product)
                    <tr>
                        <td>{{ $product->name }}</td>
                        <td>{{ $product->category->name }}</td>
                        <td @class(['number', 'danger' => $product->stock === 0])>{{ $product->stock }}</td>
                        <td class="row-actions"><a href="{{ route('admin.products.edit', $product->id) }}">Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">No products are low on stock.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection

@extends('admin.layout')
@section('title', 'Categories')
@section('content')
    <div class="heading">
        <h1>Categories <small>{{ $categories->total() }}</small></h1>
        <a class="btn" href="{{ route('admin.categories.create') }}">Add category</a>
    </div>

    <div class="card table">
        <table>
            <thead>
                <tr><th>Name</th><th class="number">Products</th><th><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td>{{ $category->name }}<div class="muted">{{ Str::limit($category->description ?? '', 80) }}</div></td>
                        <td class="number"><a href="{{ route('admin.products.index', ['category_id' => $category->id]) }}">{{ $category->products_count }}</a></td>
                        <td class="row-actions">
                            <a href="{{ route('admin.categories.edit', $category->id) }}">Edit</a>
                            <form method="POST" action="{{ route('admin.categories.destroy', $category->id) }}" onsubmit="return confirm('Delete this category?')">
                                @csrf
                                @method('DELETE')
                                <button class="link danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty">No categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $categories->links('admin.partials.pagination') }}
@endsection

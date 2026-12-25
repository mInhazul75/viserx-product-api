@extends('admin.layout')
@section('title', $category ? 'Edit category' : 'Add category')
@section('content')
    <form method="POST" action="{{ $category ? route('admin.categories.update', $category->id) : route('admin.categories.store') }}" class="card form">
        @csrf
        @if ($category)
            @method('PUT')
        @endif
        <h1>{{ $category ? 'Edit category' : 'Add category' }}</h1>

        <label for="name">Name</label>
        <input id="name" name="name" value="{{ old('name', $category?->name) }}" maxlength="255" required autofocus>
        @include('admin.partials.error', ['field' => 'name'])

        <label for="description">Description (optional)</label>
        <textarea id="description" name="description" rows="5" maxlength="5000">{{ old('description', $category?->description) }}</textarea>
        @include('admin.partials.error', ['field' => 'description'])

        <div class="actions">
            <button class="btn">Save</button>
            <a href="{{ route('admin.categories.index') }}">Cancel</a>
        </div>
    </form>
@endsection

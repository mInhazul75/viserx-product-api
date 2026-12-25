@extends('admin.layout')
@section('title', $user ? 'Edit user' : 'Add user')
@section('content')
    <form method="POST" action="{{ $user ? route('admin.users.update', $user->id) : route('admin.users.store') }}" class="card form">
        @csrf
        @if ($user)
            @method('PUT')
        @endif
        <h1>{{ $user ? 'Edit user' : 'Add user' }}</h1>

        <label for="name">Name</label>
        <input id="name" name="name" value="{{ old('name', $user?->name) }}" maxlength="255" required autofocus>
        @include('admin.partials.error', ['field' => 'name'])

        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $user?->email) }}" maxlength="255" autocomplete="off" required>
        @include('admin.partials.error', ['field' => 'email'])

        <label for="role">Role</label>
        <select id="role" name="role" required>
            @foreach (['user' => 'User', 'admin' => 'Admin'] as $value => $label)
                <option value="{{ $value }}" @selected($value === old('role', $user?->is_admin ? 'admin' : 'user'))>{{ $label }}</option>
            @endforeach
        </select>
        <p class="muted">Admins can use this panel and change everything.</p>
        @include('admin.partials.error', ['field' => 'role'])

        <label for="password">{{ $user ? 'New password (leave empty to keep the current one)' : 'Password' }}</label>
        <input id="password" type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" @required(! $user)>
        @include('admin.partials.error', ['field' => 'password'])

        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" maxlength="72" autocomplete="new-password" @required(! $user)>

        <div class="actions">
            <button class="btn">Save</button>
            <a href="{{ route('admin.users.index') }}">Cancel</a>
        </div>
    </form>
@endsection

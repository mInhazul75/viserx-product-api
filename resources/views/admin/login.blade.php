@extends('admin.layout')
@section('title', 'Log in')
@section('content')
    <form method="POST" action="{{ route('admin.login.store') }}" class="card narrow">
        @csrf
        <p class="muted">{{ config('app.name') }}</p>
        <h1>Admin login</h1>
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        @include('admin.partials.error', ['field' => 'email'])
        <label for="password">Password</label>
        <input id="password" type="password" name="password" autocomplete="current-password" required>
        @include('admin.partials.error', ['field' => 'password'])
        <div class="actions"><button class="btn">Log in</button></div>
    </form>
@endsection

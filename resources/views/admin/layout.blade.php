<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body @class(['shell' => auth('web')->check()])>
@auth('web')
    <aside class="sidebar">
        <a class="brand" href="{{ route('admin.dashboard') }}">{{ config('app.name') }}</a>
        <nav aria-label="Main menu">
            <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>Dashboard</a>
            <a href="{{ route('admin.products.index') }}" @class(['active' => request()->routeIs('admin.products.*')])>Products</a>
            <a href="{{ route('admin.categories.index') }}" @class(['active' => request()->routeIs('admin.categories.*')])>Categories</a>
            <a href="{{ route('admin.users.index') }}" @class(['active' => request()->routeIs('admin.users.*')])>Users</a>
        </nav>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button>Log out</button>
        </form>
    </aside>
@endauth
<main>
    @auth('web')
        <div class="topbar">
            <details class="profile">
                <summary>{{ auth('web')->user()->name }}</summary>
                <div class="card">
                    <strong>{{ auth('web')->user()->name }}</strong>
                    <span class="muted">{{ auth('web')->user()->email }}</span>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button class="btn secondary">Log out</button>
                    </form>
                </div>
            </details>
        </div>
    @endauth
    @if (session('success'))
        <p class="alert success" role="status">{{ session('success') }}</p>
    @endif
    @if (session('error'))
        <p class="alert error" role="alert">{{ session('error') }}</p>
    @endif
    @yield('content')
</main>
@auth('web')
    <script>
        const profile = document.querySelector('.profile');

        document.addEventListener('click', (event) => {
            if (!profile.contains(event.target)) {
                profile.open = false;
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && profile.open) {
                profile.open = false;
                profile.querySelector('summary').focus();
            }
        });
    </script>
@endauth
</body>
</html>

@extends('admin.layout')
@section('title', 'Users')
@section('content')
    <div class="heading">
        <h1>Users <small>{{ $users->total() }}</small></h1>
        <a class="btn" href="{{ route('admin.users.create') }}">Add user</a>
    </div>

    <form method="GET" class="filters">
        <input type="search" name="search" value="{{ $search }}" maxlength="255" placeholder="Search by name or email" aria-label="Search by name or email">
        <button class="btn secondary">Search</button>
        @if ($search !== null)
            <a href="{{ route('admin.users.index') }}">Clear</a>
        @endif
    </form>

    <div class="card table">
        <table>
            <thead>
                <tr><th>Name</th><th>Email</th><th>Role</th><th class="number">Products</th><th>Joined</th><th><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->is_admin ? 'Admin' : 'User' }}</td>
                        <td class="number">{{ $user->products_count }}</td>
                        <td>{{ $user->created_at?->format('d M Y') }}</td>
                        <td class="row-actions">
                            <a href="{{ route('admin.users.edit', $user->id) }}">Edit</a>
                            @if ($user->id !== auth('web')->id())
                                <form method="POST" action="{{ route('admin.users.destroy', $user->id) }}" onsubmit="return confirm('Delete this user? Their products will be kept.')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="link danger">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">No users found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links('admin.partials.pagination') }}
@endsection

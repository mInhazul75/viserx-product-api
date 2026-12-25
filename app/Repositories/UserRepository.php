<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\Auth\RegisterData;
use App\DTOs\User\UserData;
use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserRepository implements UserRepositoryInterface
{
    public function paginate(?string $search, int $perPage): LengthAwarePaginator
    {
        $query = User::withCount('products');

        if ($search !== null) {
            $query->whereAny(['name', 'email'], 'like', "%{$search}%");
        }

        return $query->orderByDesc('id')->paginate($perPage)->withQueryString();
    }

    public function count(): int
    {
        return User::count();
    }

    public function findOrFail(int $id): User
    {
        return User::findOrFail($id);
    }

    public function create(RegisterData $data): User
    {
        return User::create([
            'name' => $data->name,
            'email' => $data->email,
            'password' => $data->password,
        ]);
    }

    public function save(User $user, UserData $data): User
    {
        $user->name = $data->name;
        $user->email = $data->email;
        $user->is_admin = $data->isAdmin;

        // empty password on edit = keep the old one
        if ($data->password !== null) {
            $user->password = $data->password;
        }

        $user->save();

        return $user;
    }

    public function delete(User $user): void
    {
        $user->delete();
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\User\UserData;
use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserService
{
    public function __construct(private readonly UserRepositoryInterface $users)
    {
    }

    public function paginate(?string $search): LengthAwarePaginator
    {
        return $this->users->paginate($search, 15);
    }

    public function find(int $id): User
    {
        return $this->users->findOrFail($id);
    }

    public function create(UserData $data): User
    {
        return $this->users->save(new User(), $data);
    }

    public function update(int $id, UserData $data): User
    {
        $user = $this->users->findOrFail($id);

        return $this->users->save($user, $data);
    }

    public function delete(int $id): void
    {
        $this->users->delete($this->users->findOrFail($id));
    }
}

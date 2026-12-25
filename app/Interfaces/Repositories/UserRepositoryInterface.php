<?php

declare(strict_types=1);

namespace App\Interfaces\Repositories;

use App\DTOs\Auth\RegisterData;
use App\DTOs\User\UserData;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UserRepositoryInterface
{
    public function paginate(?string $search, int $perPage): LengthAwarePaginator;

    public function count(): int;

    public function findOrFail(int $id): User;

    public function create(RegisterData $data): User;

    public function save(User $user, UserData $data): User;

    public function delete(User $user): void;
}

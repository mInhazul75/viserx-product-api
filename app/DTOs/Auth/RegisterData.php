<?php

declare(strict_types=1);

namespace App\DTOs\Auth;

class RegisterData
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $password,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self($data['name'], $data['email'], $data['password']);
    }
}

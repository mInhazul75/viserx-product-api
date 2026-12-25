<?php

declare(strict_types=1);

namespace App\DTOs\Category;

class CategoryData
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $description,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self($data['name'], $data['description'] ?? null);
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
        ];
    }
}

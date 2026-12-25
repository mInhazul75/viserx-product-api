<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use App\DTOs\User\UserData;
use App\Http\Requests\Auth\Concerns\NormalizesEmail;
use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    use NormalizesEmail;

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
            'role' => ['required', 'string', 'in:user,admin'],
        ];
    }

    public function toDto(): UserData
    {
        return UserData::fromArray($this->validated());
    }
}

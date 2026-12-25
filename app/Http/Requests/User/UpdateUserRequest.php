<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Validation\Rule;

class UpdateUserRequest extends StoreUserRequest
{
    public function rules(): array
    {
        $id = (int) $this->route('id');
        $rules = parent::rules();

        $rules['email'] = [
            'bail', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id),
        ];
        $rules['password'] = ['nullable', 'string', 'min:8', 'max:72', 'confirmed'];

        // admins can't remove their own admin role and lock themselves out
        if ($id === $this->user()->id) {
            $rules['role'] = ['required', 'string', 'in:admin'];
        }

        return $rules;
    }

    public function messages(): array
    {
        if ((int) $this->route('id') === $this->user()->id) {
            return ['role.in' => 'You cannot remove your own admin role.'];
        }

        return [];
    }
}

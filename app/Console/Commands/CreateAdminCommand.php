<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateAdminCommand extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Create a user who can sign in to the admin panel';

    public function handle(): int
    {
        $input = [
            'name' => $this->ask('Name'),
            'email' => Str::lower((string) $this->ask('Email')),
            'password' => $this->secret('Password (8 to 72 characters)'),
        ];

        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = new User($validator->validated());
        $user->is_admin = true;
        $user->save();

        $this->info("Admin {$user->email} created.");

        return self::SUCCESS;
    }
}

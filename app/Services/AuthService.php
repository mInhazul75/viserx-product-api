<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\Auth\AuthToken;
use App\DTOs\Auth\LoginData;
use App\DTOs\Auth\RegisterData;
use App\Interfaces\Repositories\UserRepositoryInterface;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\SecretMissingException;
use PHPOpenSourceSaver\JWTAuth\JWTGuard;

class AuthService
{
    public function __construct(private readonly UserRepositoryInterface $users)
    {
    }

    public function register(RegisterData $data): array
    {
        $user = $this->users->create($data);
        $token = $this->guard()->login($user);

        return [
            'user' => $user,
            'token' => $this->makeToken($token),
        ];
    }

    public function login(LoginData $data): AuthToken
    {
        $token = $this->guard()->attempt([
            'email' => $data->email,
            'password' => $data->password,
        ]);

        if (! $token) {
            throw new AuthenticationException('Invalid email or password.');
        }

        return $this->makeToken($token);
    }

    public function logout(): void
    {
        $this->guard()->logout();
    }

    public function refresh(): AuthToken
    {
        try {
            $token = $this->guard()->refresh();
        } catch (SecretMissingException $exception) {
            // wrong server config, not a token problem
            throw $exception;
        } catch (JWTException) {
            throw new AuthenticationException('The token is missing, invalid or can no longer be refreshed.');
        }

        return $this->makeToken($token);
    }

    private function makeToken(string $token): AuthToken
    {
        $expiresIn = $this->guard()->factory()->getTTL() * 60;

        return new AuthToken($token, $expiresIn);
    }

    private function guard(): JWTGuard
    {
        return Auth::guard('api');
    }
}

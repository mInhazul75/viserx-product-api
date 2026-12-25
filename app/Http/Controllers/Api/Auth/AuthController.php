<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController
{
    public function __construct(private readonly AuthService $authService)
    {
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->toDto());

        return ApiResponse::success('User registered successfully', [
            'user' => new UserResource($result['user']),
            ...$result['token']->toArray(),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        return ApiResponse::success(
            'Logged in successfully',
            $this->authService->login($request->toDto())->toArray(),
        );
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success('User retrieved successfully', new UserResource($request->user()));
    }

    public function logout(): JsonResponse
    {
        $this->authService->logout();

        return ApiResponse::success('Logged out successfully');
    }

    public function refresh(): JsonResponse
    {
        return ApiResponse::success('Token refreshed successfully', $this->authService->refresh()->toArray());
    }
}

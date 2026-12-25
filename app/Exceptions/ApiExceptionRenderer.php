<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Http\Responses\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class ApiExceptionRenderer
{
    public function __invoke(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') || $exception instanceof HttpResponseException) {
            return null;
        }

        if ($exception instanceof ValidationException) {
            return ApiResponse::error('Validation failed', $exception->status, $exception->errors());
        }

        if ($exception instanceof AuthenticationException) {
            return ApiResponse::error($exception->getMessage(), 401);
        }

        if ($exception instanceof UniqueConstraintViolationException) {
            return ApiResponse::error('A record with the same unique value already exists.', 409);
        }

        if ($exception instanceof NotFoundHttpException) {
            return ApiResponse::error($this->notFoundMessage($exception), 404);
        }

        if ($exception instanceof HttpExceptionInterface) {
            $message = $exception->getMessage() ?: 'Request failed.';

            return ApiResponse::error($message, $exception->getStatusCode(), [], $exception->getHeaders());
        }

        return ApiResponse::error('An unexpected error occurred. Please try again later.', 500);
    }

    private function notFoundMessage(NotFoundHttpException $exception): string
    {
        $previous = $exception->getPrevious();

        if ($previous instanceof ModelNotFoundException) {
            return class_basename($previous->getModel()) . ' not found.';
        }

        return 'The requested resource was not found.';
    }
}

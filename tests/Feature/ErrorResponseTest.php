<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorResponseTest extends TestCase
{
    use RefreshDatabase;

    public function test_errors_are_json_even_without_an_accept_header(): void
    {
        $this->get('/api/v1/categories')->assertUnauthorized()->assertJsonPath('success', false);
        $this->post('/api/v1/auth/login')->assertUnprocessable()->assertJsonPath('message', 'Validation failed');
    }

    public function test_unknown_routes_and_oversized_ids_return_not_found(): void
    {
        $this->authenticate();

        foreach (['unknown', 'products/abc', 'products/99999999999999999999'] as $uri) {
            $this->getJson("/api/v1/{$uri}")
                ->assertNotFound()
                ->assertExactJson(['success' => false, 'message' => 'The requested resource was not found.']);
        }
    }

    public function test_unsupported_methods_return_method_not_allowed(): void
    {
        $this->patchJson('/api/v1/products')->assertMethodNotAllowed()->assertJsonPath('success', false);
    }
}

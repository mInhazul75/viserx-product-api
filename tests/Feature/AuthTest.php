<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_use_the_returned_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Jane Doe',
            'email' => 'Jane@Example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'jane@example.com')
            ->assertJsonPath('data.token_type', 'bearer')
            ->assertJsonPath('data.expires_in', 3600)
            ->assertJsonMissingPath('data.user.password');

        $this->assertTrue(Hash::check('secret-password', User::query()->sole()->password));

        $this->startNewRequest()
            ->withToken($response->json('data.access_token'))
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.name', 'Jane Doe');
    }

    public function test_registration_validates_input(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/v1/auth/register', [
            'email' => 'TAKEN@example.com',
            'password' => 'short',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Validation failed')
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_user_can_log_in(): void
    {
        $user = User::factory()->create();

        $token = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['data' => ['access_token', 'token_type', 'expires_in']])
            ->json('data.access_token');

        $this->startNewRequest()
            ->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_login_rejects_wrong_credentials(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertUnauthorized()
            ->assertExactJson(['success' => false, 'message' => 'Invalid email or password.']);
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'a@example.com', 'password' => 'wrong'])
                ->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'a@example.com', 'password' => 'wrong'])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertJsonPath('success', false);
    }

    public function test_logout_invalidates_the_token(): void
    {
        $this->authenticate()->postJson('/api/v1/auth/logout')->assertOk();

        $this->startNewRequest()->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->startNewRequest()->postJson('/api/v1/auth/refresh')->assertUnauthorized();
    }

    public function test_refresh_rotates_the_token(): void
    {
        $token = $this->authenticate()
            ->postJson('/api/v1/auth/refresh')
            ->assertOk()
            ->json('data.access_token');

        $this->startNewRequest()->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->startNewRequest()->withToken($token)->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_expired_token_is_rejected_but_can_be_refreshed(): void
    {
        $this->authenticate();
        $this->travel(61)->minutes();

        $this->startNewRequest()->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->startNewRequest()->postJson('/api/v1/auth/refresh')->assertOk();
    }

    public function test_token_cannot_be_refreshed_after_the_refresh_window(): void
    {
        $this->authenticate();
        $this->travel(15)->days();

        $this->postJson('/api/v1/auth/refresh')->assertUnauthorized();
    }

    public function test_tampered_token_is_rejected(): void
    {
        $token = JWTAuth::fromUser(User::factory()->create());
        [$header, $payload] = explode('.', $token);

        $this->withToken("{$header}.{$payload}.invalidsignature")
            ->getJson('/api/v1/categories')
            ->assertUnauthorized();
    }

    public function test_products_can_be_viewed_without_a_token(): void
    {
        $product = Product::factory()->create();

        $this->getJson('/api/v1/products')->assertOk();
        $this->getJson("/api/v1/products/slug/{$product->slug}")->assertOk()->assertJsonPath('data.id', $product->id);
    }

    #[DataProvider('protectedRoutes')]
    public function test_protected_routes_require_a_token(string $method, string $uri): void
    {
        $this->json($method, $uri)
            ->assertUnauthorized()
            ->assertExactJson(['success' => false, 'message' => 'Unauthenticated.']);
    }

    public static function protectedRoutes(): array
    {
        $routes = [
            ['GET', '/api/v1/auth/me'],
            ['POST', '/api/v1/auth/logout'],
            ['GET', '/api/v1/categories'],
        ];

        foreach (['products', 'categories'] as $resource) {
            array_push(
                $routes,
                ['POST', "/api/v1/{$resource}"],
                ['GET', "/api/v1/{$resource}/1"],
                ['PUT', "/api/v1/{$resource}/1"],
                ['DELETE', "/api/v1/{$resource}/1"],
            );
        }

        return array_combine(array_map(fn (array $route): string => implode(' ', $route), $routes), $routes);
    }
}

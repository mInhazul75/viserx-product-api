<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        $this->user = User::factory()->create();
        $this->authenticate($this->user);
    }

    public function test_product_can_be_created(): void
    {
        $category = Category::factory()->create(['name' => 'Electronics']);

        $response = $this->postJson('/api/v1/products', [
            'name' => 'Laptop',
            'description' => 'Business laptop',
            'price' => 75000,
            'category_id' => $category->id,
        ])
            ->assertCreated()
            ->assertJson([
                'success' => true,
                'message' => 'Product created successfully',
                'data' => [
                    'name' => 'Laptop',
                    'description' => 'Business laptop',
                    'price' => 75000,
                    'category' => ['id' => $category->id, 'name' => 'Electronics'],
                    'user' => ['id' => $this->user->id, 'name' => $this->user->name, 'role' => 'user'],
                ],
            ]);

        $this->assertDatabaseHas('products', ['id' => $response->json('data.id'), 'name' => 'Laptop', 'user_id' => $this->user->id]);
    }

    public function test_owner_cannot_be_chosen_by_the_client(): void
    {
        $this->postJson('/api/v1/products', [
            'name' => 'Laptop',
            'price' => 10,
            'category_id' => Category::factory()->create()->id,
            'user_id' => User::factory()->create()->id,
        ])->assertCreated()->assertJsonPath('data.user.id', $this->user->id);
    }

    public function test_users_cannot_change_products_they_do_not_own(): void
    {
        $products = [
            Product::factory()->for(User::factory())->create(),
            Product::factory()->create(['user_id' => null]),
        ];

        foreach ($products as $product) {
            $this->getJson("/api/v1/products/{$product->id}")->assertOk();
            $this->putJson("/api/v1/products/{$product->id}", [
                'name' => 'Changed',
                'price' => 1,
                'category_id' => $product->category_id,
            ])->assertForbidden()->assertJsonPath('success', false);
            $this->deleteJson("/api/v1/products/{$product->id}")->assertForbidden();
            $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => $product->name]);
        }

        $this->getJson("/api/v1/products/{$products[1]->id}")->assertJsonPath('data.user', null);
    }

    public function test_admin_can_change_any_product_without_becoming_its_owner(): void
    {
        $product = Product::factory()->for($this->user)->create();
        $this->authenticate(User::factory()->admin()->create());

        $this->putJson("/api/v1/products/{$product->id}", [
            'name' => 'Changed',
            'price' => 1,
            'category_id' => $product->category_id,
        ])->assertOk()->assertJsonPath('data.user.id', $this->user->id);
        $this->deleteJson("/api/v1/products/{$product->id}")->assertOk();
    }

    public function test_products_are_kept_when_their_owner_is_deleted(): void
    {
        $owner = User::factory()->create();
        $product = Product::factory()->for($owner)->create();

        $owner->delete();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'user_id' => null]);
    }

    public function test_product_can_be_shown(): void
    {
        $product = Product::factory()->create(['price' => 19.99]);

        $this->getJson("/api/v1/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.price', 19.99)
            ->assertJsonPath('data.category.id', $product->category_id);
    }

    public function test_update_replaces_the_product(): void
    {
        $product = Product::factory()->for($this->user)->create(['description' => 'Old']);
        $category = Category::factory()->create();

        $this->putJson("/api/v1/products/{$product->id}", [
            'name' => 'Renamed',
            'price' => 12.5,
            'category_id' => $category->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Renamed')
            ->assertJsonPath('data.description', null)
            ->assertJsonPath('data.price', 12.5)
            ->assertJsonPath('data.category.name', $category->name);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => $category->id]);
    }

    public function test_product_can_be_deleted(): void
    {
        $product = Product::factory()->for($this->user)->create();

        $this->deleteJson("/api/v1/products/{$product->id}")->assertOk();

        $this->assertModelMissing($product);
    }

    public function test_slug_is_unique_and_stays_the_same_when_the_name_changes(): void
    {
        $first = Product::factory()->create(['name' => 'Gaming Mouse']);
        $second = Product::factory()->create(['name' => 'Gaming Mouse']);

        $this->assertSame('gaming-mouse', $first->slug);
        $this->assertSame('gaming-mouse-2', $second->slug);

        $first->update(['name' => 'Office Mouse']);

        $this->getJson('/api/v1/products/slug/gaming-mouse')
            ->assertOk()
            ->assertJsonPath('data.id', $first->id)
            ->assertJsonPath('data.name', 'Office Mouse');
        $this->getJson('/api/v1/products/slug/office-mouse')->assertNotFound();
    }

    public function test_slug_can_be_edited(): void
    {
        $product = Product::factory()->for($this->user)->create(['name' => 'Gaming Mouse']);
        Product::factory()->create(['name' => 'Keyboard']);
        $uri = "/api/v1/products/{$product->id}";
        $data = ['name' => 'Gaming Mouse', 'price' => 10, 'category_id' => $product->category_id];

        $this->putJson($uri, [...$data, 'slug' => 'pro-mouse'])->assertOk()->assertJsonPath('data.slug', 'pro-mouse');
        $this->putJson($uri, [...$data, 'slug' => 'pro-mouse'])->assertOk();
        $this->putJson($uri, $data)->assertOk()->assertJsonPath('data.slug', 'pro-mouse');
        $this->putJson($uri, [...$data, 'slug' => ''])->assertOk()->assertJsonPath('data.slug', 'pro-mouse');

        foreach (['keyboard', 'Pro Mouse', 'pro--mouse', '-pro', 'pro/mouse'] as $slug) {
            $this->putJson($uri, [...$data, 'slug' => $slug])->assertUnprocessable()->assertJsonValidationErrors('slug');
        }
    }

    public function test_name_without_latin_letters_still_gets_a_slug(): void
    {
        $this->assertSame('product', Product::factory()->create(['name' => '!!!'])->slug);
    }

    public function test_missing_product_returns_not_found(): void
    {
        $this->getJson('/api/v1/products/999')
            ->assertNotFound()
            ->assertExactJson(['success' => false, 'message' => 'Product not found.']);
        $this->deleteJson('/api/v1/products/999')->assertNotFound();
    }

    #[DataProvider('invalidPayloads')]
    public function test_invalid_products_are_rejected(array $overrides, string $field): void
    {
        $product = Product::factory()->create();
        $payload = [
            'name' => 'Laptop',
            'price' => 10,
            'category_id' => $product->category_id,
            ...$overrides,
        ];

        $this->postJson('/api/v1/products', $payload)->assertUnprocessable()->assertOnlyJsonValidationErrors($field);
        $this->putJson("/api/v1/products/{$product->id}", $payload)
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors($field);

        $this->assertDatabaseCount('products', 1);
        Queue::assertNothingPushed();
    }

    public static function invalidPayloads(): array
    {
        return [
            'missing name' => [['name' => null], 'name'],
            'non-string name' => [['name' => ['a']], 'name'],
            'non-string description' => [['description' => 5], 'description'],
            'missing price' => [['price' => null], 'price'],
            'negative price' => [['price' => -1], 'price'],
            'non-numeric price' => [['price' => 'free'], 'price'],
            'too precise price' => [['price' => 1.999], 'price'],
            'price beyond column range' => [['price' => 10000000000], 'price'],
            'missing category' => [['category_id' => null], 'category_id'],
            'unknown category' => [['category_id' => 999], 'category_id'],
            'array category' => [['category_id' => [1]], 'category_id'],
        ];
    }

    public function test_negative_price_message(): void
    {
        $this->postJson('/api/v1/products', ['price' => -1])
            ->assertJsonPath('errors.price.0', 'The price field must be greater than or equal to 0.');
    }

    public function test_products_are_paginated(): void
    {
        Product::factory()->count(5)->create();

        $response = $this->getJson('/api/v1/products?per_page=2&page=2&sort_by=price')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta', ['current_page' => 2, 'per_page' => 2, 'last_page' => 3, 'total' => 5]);

        $this->assertStringContainsString('sort_by=price', $response->json('links.next'));
    }

    public function test_products_can_be_searched_by_name(): void
    {
        Product::factory()->create(['name' => 'Gaming Laptop']);
        Product::factory()->create(['name' => '100% Cotton Shirt']);

        $this->assertSame(['Gaming Laptop'], $this->listNames('search=laptop'));
        $this->assertSame(['100% Cotton Shirt'], $this->listNames('search=%25'));
        $this->assertSame([], $this->listNames('search=_'));
    }

    public function test_products_can_be_filtered_by_category(): void
    {
        $product = Product::factory()->create(['name' => 'Wanted']);
        Product::factory()->create();

        $this->assertSame(['Wanted'], $this->listNames("category_id={$product->category_id}"));
        $this->assertSame([], $this->listNames('category_id=999'));
    }

    public function test_products_can_be_sorted(): void
    {
        Product::factory()->create(['name' => 'Middle', 'price' => 20, 'created_at' => now()->subDays(3)]);
        Product::factory()->create(['name' => 'Cheap', 'price' => 3, 'created_at' => now()->subDay()]);
        Product::factory()->create(['name' => 'Costly', 'price' => 100, 'created_at' => now()->subDays(2)]);

        $this->assertSame(['Cheap', 'Middle', 'Costly'], $this->listNames('sort_by=price&sort_direction=asc'));
        $this->assertSame(['Costly', 'Middle', 'Cheap'], $this->listNames('sort_by=price&sort_direction=desc'));
        $this->assertSame(['Middle', 'Costly', 'Cheap'], $this->listNames('sort_by=created_at&sort_direction=asc'));
        $this->assertSame(['Cheap', 'Costly', 'Middle'], $this->listNames(''));
    }

    public function test_invalid_list_parameters_are_rejected(): void
    {
        $this->getJson('/api/v1/products?sort_by=password&sort_direction=up&per_page=101&category_id=x')
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['sort_by', 'sort_direction', 'per_page', 'category_id']);
    }

    public function test_listing_does_not_trigger_n_plus_one_queries(): void
    {
        Product::factory()->count(2)->for(User::factory())->create();
        $baseline = $this->countListQueries();

        for ($i = 0; $i < 8; $i++) {
            Product::factory()->for(User::factory())->create();
        }

        $this->assertSame($baseline, $this->countListQueries());
    }

    private function countListQueries(): int
    {
        $this->startNewRequest();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/v1/products')->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    private function listNames(string $query): array
    {
        return $this->getJson("/api/v1/products?{$query}")->assertOk()->json('data.*.name');
    }
}

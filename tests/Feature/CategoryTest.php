<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\CategoryHasProductsException;
use App\Interfaces\Repositories\CategoryRepositoryInterface;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Repositories\CategoryRepository;
use App\Services\CategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authenticate(User::factory()->admin()->create());
    }

    public function test_non_admins_can_only_read_categories(): void
    {
        $category = Category::factory()->create();
        $this->authenticate();

        $this->getJson('/api/v1/categories')->assertOk();
        $this->getJson("/api/v1/categories/{$category->id}")->assertOk();
        $this->postJson('/api/v1/categories', ['name' => 'Garden'])->assertForbidden()->assertJsonPath('success', false);
        $this->putJson("/api/v1/categories/{$category->id}", ['name' => 'Garden'])->assertForbidden();
        $this->deleteJson("/api/v1/categories/{$category->id}")->assertForbidden();

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => $category->name]);
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_categories_are_listed_with_product_counts(): void
    {
        $category = Category::factory()->create(['name' => 'Alpha']);
        Product::factory()->count(2)->for($category)->create();
        Category::factory()->create(['name' => 'Beta']);

        $this->getJson('/api/v1/categories?per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Alpha')
            ->assertJsonPath('data.0.products_count', 2)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_category_can_be_shown(): void
    {
        $category = Category::factory()->create();

        $this->getJson("/api/v1/categories/{$category->id}")
            ->assertOk()
            ->assertJsonPath('data.name', $category->name)
            ->assertJsonPath('data.products_count', 0);
    }

    public function test_category_can_be_created(): void
    {
        $this->postJson('/api/v1/categories', ['name' => 'Garden', 'description' => 'Plants'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Garden')
            ->assertJsonPath('data.products_count', 0);

        $this->assertDatabaseHas('categories', ['name' => 'Garden', 'description' => 'Plants']);
    }

    public function test_category_name_is_required_and_unique(): void
    {
        $existing = Category::factory()->create();
        $other = Category::factory()->create();

        $this->postJson('/api/v1/categories', [])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/v1/categories', ['name' => $existing->name])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
        $this->putJson("/api/v1/categories/{$other->id}", ['name' => $existing->name])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_category_can_be_updated_keeping_its_name(): void
    {
        $category = Category::factory()->create();

        $this->putJson("/api/v1/categories/{$category->id}", ['name' => $category->name, 'description' => 'Changed'])
            ->assertOk()
            ->assertJsonPath('data.description', 'Changed');

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'description' => 'Changed']);
    }

    public function test_empty_category_can_be_deleted(): void
    {
        $category = Category::factory()->create();

        $this->deleteJson("/api/v1/categories/{$category->id}")->assertOk()->assertJsonPath('success', true);

        $this->assertModelMissing($category);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();

        $this->deleteJson("/api/v1/categories/{$product->category_id}")
            ->assertConflict()
            ->assertExactJson([
                'success' => false,
                'message' => 'This category cannot be deleted because it still has products. '
                    . 'Move or delete them first.',
            ]);

        $this->assertDatabaseHas('categories', ['id' => $product->category_id]);
    }

    public function test_foreign_key_protects_against_products_added_during_deletion(): void
    {
        $category = Category::factory()->create();

        $this->app->bind(CategoryRepositoryInterface::class, fn () => new class () extends CategoryRepository {
            public function delete(Category $category): void
            {
                Product::factory()->for($category)->create();
                parent::delete($category);
            }
        });

        $this->expectException(CategoryHasProductsException::class);

        $this->app->make(CategoryService::class)->delete($category->id);
    }

    public function test_missing_category_returns_not_found(): void
    {
        $this->getJson('/api/v1/categories/999')
            ->assertNotFound()
            ->assertExactJson(['success' => false, 'message' => 'Category not found.']);
        $this->putJson('/api/v1/categories/999', ['name' => 'Garden'])->assertNotFound();
        $this->deleteJson('/api/v1/categories/999')->assertNotFound();
    }
}

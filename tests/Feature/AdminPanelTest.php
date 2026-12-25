<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create()->forceFill(['is_admin' => true]);
    }

    private function actingAsAdmin(): static
    {
        $admin = $this->admin();
        $admin->save();

        return $this->actingAs($admin, 'web');
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        foreach (['dashboard', 'products', 'products/create', 'categories', 'categories/create', 'users'] as $uri) {
            $this->get("/admin/{$uri}")->assertRedirect('/admin/login');
        }

        $this->get('/admin/login')->assertOk()->assertSee('Admin login');
        $this->post('/admin/products')->assertRedirect('/admin/login');
    }

    public function test_admin_can_log_in_and_out(): void
    {
        $admin = $this->admin();
        $admin->save();

        $this->post('/admin/login', ['email' => strtoupper($admin->email), 'password' => 'password'])
            ->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin, 'web');
        $this->get('/admin/login')->assertRedirect('/admin/dashboard');

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest('web');
    }

    public function test_wrong_password_and_non_admins_are_rejected(): void
    {
        $admin = $this->admin();
        $admin->save();
        $user = User::factory()->create();

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_a_session_without_admin_rights_is_ended(): void
    {
        $this->actingAs(User::factory()->create(), 'web')->get('/admin/products')->assertRedirect('/admin/login');
        $this->assertGuest('web');
    }

    public function test_api_registration_cannot_create_an_admin(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Jane',
            'email' => 'jane@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'is_admin' => true,
        ])->assertCreated();

        $this->assertDatabaseHas('users', ['email' => 'jane@example.com', 'is_admin' => false]);
    }

    public function test_products_can_be_managed(): void
    {
        $category = Category::factory()->create(['name' => 'Electronics']);
        $this->actingAsAdmin();

        $this->get('/admin/products/create')->assertOk()->assertSee('Electronics');
        $this->post('/admin/products', ['name' => '<b>Laptop</b>', 'price' => '10.50', 'category_id' => $category->id])
            ->assertRedirect('/admin/products');

        $product = Product::query()->sole();
        $this->assertSame(auth('web')->id(), $product->user_id);
        $this->get('/admin/products')->assertOk()->assertSee('(Admin)')->assertSee('<b>Laptop</b>')->assertSee('10.50')->assertSee('Electronics');
        $this->get("/admin/products/{$product->id}/edit")->assertOk()->assertSee('10.50');

        $this->put("/admin/products/{$product->id}", ['name' => 'Phone', 'price' => '20', 'category_id' => $category->id])
            ->assertRedirect('/admin/products');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Phone', 'price' => 20]);

        $this->delete("/admin/products/{$product->id}")->assertRedirect();
        $this->assertDatabaseEmpty('products');
        $this->get("/admin/products/{$product->id}/edit")->assertNotFound();
    }

    public function test_product_slug_can_be_edited(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'web');
        $product = Product::factory()->create(['name' => 'Phone']);
        $data = ['name' => 'Phone', 'price' => 20, 'category_id' => $product->category_id];

        $this->get('/admin/products/create')->assertDontSee('name="slug"', false);
        $this->get("/admin/products/{$product->id}/edit")->assertSee('value="phone"', false);
        $this->put("/admin/products/{$product->id}", [...$data, 'slug' => 'smart-phone'])->assertSessionHasNoErrors();
        $this->assertSame('smart-phone', $product->refresh()->slug);
        $this->put("/admin/products/{$product->id}", [...$data, 'slug' => 'Smart Phone'])->assertSessionHasErrors('slug');
    }

    public function test_products_can_be_filtered_and_paginated(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(16)->for($category)->create();
        Product::factory()->create(['name' => 'Unique kettle']);
        $this->actingAsAdmin();

        $this->get('/admin/products')->assertSee('Page 1 of 2');
        $this->get('/admin/products?page=9')->assertRedirect();
        $this->get('/admin/products?search=kettle')->assertViewHas('products', fn ($products): bool => $products->total() === 1);
        $this->get("/admin/products?category_id={$category->id}")
            ->assertViewHas('products', fn ($products): bool => $products->total() === 16);
    }

    public function test_product_list_shows_who_added_each_product(): void
    {
        $user = User::factory()->create(['name' => 'Rahim']);
        $product = Product::factory()->for($user)->create();
        Product::factory()->create();

        $this->actingAsAdmin()->get('/admin/products')
            ->assertOk()
            ->assertSee('Rahim (User)')
            ->assertSee($user->email)
            ->assertSee('Unknown');

        $this->put("/admin/products/{$product->id}", ['name' => 'Edited', 'price' => 5, 'category_id' => $product->category_id])
            ->assertRedirect('/admin/products');
        $this->assertDatabaseHas('products', ['name' => 'Edited', 'user_id' => $user->id]);
    }

    public function test_invalid_product_is_rejected(): void
    {
        $this->actingAsAdmin()
            ->from('/admin/products/create')
            ->post('/admin/products', ['name' => 'Kept name', 'price' => '-1'])
            ->assertRedirect('/admin/products/create')
            ->assertSessionHasErrors(['price', 'category_id']);
        $this->get('/admin/products/create')->assertSee('Kept name')->assertSee('greater than or equal to 0');
    }

    public function test_categories_can_be_managed(): void
    {
        $this->actingAsAdmin();

        $this->get('/admin/categories/create')->assertOk();
        $this->post('/admin/categories', ['name' => 'Books'])->assertRedirect('/admin/categories');
        $category = Category::query()->sole();
        $this->get('/admin/categories')->assertOk()->assertSee('Books');
        $this->get("/admin/categories/{$category->id}/edit")->assertOk()->assertSee('Books');

        $this->post('/admin/categories', ['name' => 'Books'])->assertSessionHasErrors('name');
        $this->put("/admin/categories/{$category->id}", ['name' => 'Novels'])->assertRedirect('/admin/categories');
        $this->assertDatabaseHas('categories', ['name' => 'Novels']);

        $this->delete("/admin/categories/{$category->id}")->assertSessionHas('success');
        $this->assertDatabaseEmpty('categories');
    }

    public function test_category_with_products_is_not_deleted(): void
    {
        $product = Product::factory()->create();

        $this->actingAsAdmin()->delete("/admin/categories/{$product->category_id}")->assertSessionHas('error');
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_admin_command_creates_an_admin(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Name', 'Admin')
            ->expectsQuestion('Email', 'Admin@Example.com')
            ->expectsQuestion('Password (8 to 72 characters)', 'secret-password')
            ->assertSuccessful();

        $this->assertTrue(User::query()->where('email', 'admin@example.com')->sole()->is_admin);
    }
}

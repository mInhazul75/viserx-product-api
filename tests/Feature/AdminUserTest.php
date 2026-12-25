<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin, 'web');
    }

    public function test_dashboard_shows_counts_and_stock(): void
    {
        $category = Category::factory()->create();
        Product::factory()->for($category)->create(['name' => 'Plenty', 'stock' => 50]);
        Product::factory()->for($category)->create(['name' => 'Nearly gone', 'stock' => 10]);
        Product::factory()->for($category)->create(['name' => 'Sold out', 'stock' => 0]);

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertViewHasAll([
                'productCount' => 3,
                'categoryCount' => 1,
                'userCount' => 1,
                'totalStock' => 60,
                'lowStockCount' => 1,
                'outOfStockCount' => 1,
            ])
            ->assertSeeInOrder(['Sold out', 'Nearly gone'])
            ->assertDontSee('Plenty');
    }

    public function test_dashboard_works_without_data(): void
    {
        $this->get('/admin/dashboard')->assertOk()->assertSee('No products are low on stock.');
    }

    public function test_users_can_be_listed_and_searched(): void
    {
        $user = User::factory()->create(['name' => 'Rahim']);
        Product::factory()->for($user)->create();

        $this->get('/admin/users')->assertOk()->assertSee('Rahim')->assertSee($this->admin->email);
        $this->get('/admin/users?search=rahi')
            ->assertViewHas('users', fn ($users) => $users->total() === 1 && $users->first()->products_count === 1);
    }

    public function test_users_can_be_created(): void
    {
        $data = ['name' => 'Karim', 'email' => 'Karim@Example.com', 'role' => 'user'];
        $password = ['password' => 'secret-password', 'password_confirmation' => 'secret-password'];

        $this->get('/admin/users/create')->assertOk();
        $this->post('/admin/users', $data)->assertSessionHasErrors('password');
        $this->post('/admin/users', [...$data, ...$password, 'role' => 'owner'])->assertSessionHasErrors('role');
        $this->post('/admin/users', [...$data, ...$password])->assertRedirect('/admin/users');
        $this->post('/admin/users', [...$data, ...$password])->assertSessionHasErrors('email');

        $user = User::where('email', 'karim@example.com')->sole();
        $this->assertFalse($user->is_admin);
        $this->assertTrue(Hash::check('secret-password', $user->password));
    }

    public function test_users_can_be_updated(): void
    {
        $user = User::factory()->create();
        $data = ['name' => 'Changed', 'email' => $user->email, 'role' => 'admin', 'password' => ''];

        $this->get("/admin/users/{$user->id}/edit")->assertOk()->assertSee($user->email);
        $this->put("/admin/users/{$user->id}", $data)->assertRedirect('/admin/users')->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Changed', $user->name);
        $this->assertTrue($user->is_admin);
        $this->assertTrue(Hash::check('password', $user->password));

        $this->put("/admin/users/{$user->id}", [
            ...$data,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_users_can_be_deleted_and_their_products_are_kept(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->for($user)->create();

        $this->delete("/admin/users/{$user->id}")->assertSessionHas('success');

        $this->assertModelMissing($user);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'user_id' => null]);
        $this->get('/admin/users/999')->assertStatus(405);
        $this->get('/admin/users/999/edit')->assertNotFound();
    }

    public function test_admins_cannot_delete_or_demote_themselves(): void
    {
        $uri = "/admin/users/{$this->admin->id}";

        $this->delete($uri)->assertSessionHas('error');
        $this->put($uri, ['name' => 'Me', 'email' => $this->admin->email, 'role' => 'user'])->assertSessionHasErrors('role');
        $this->put($uri, ['name' => 'Me', 'email' => $this->admin->email, 'role' => 'admin'])->assertSessionHasNoErrors();

        $this->assertTrue($this->admin->refresh()->is_admin);
        $this->assertSame('Me', $this->admin->name);
    }
}

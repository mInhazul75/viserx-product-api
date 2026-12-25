<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductInventoryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Storage::fake(ProductImage::DISK);
        $this->user = User::factory()->create();
        $this->authenticate($this->user);
    }

    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Shirt',
            'price' => 500,
            'category_id' => Category::query()->value('id') ?? Category::factory()->create()->id,
            ...$overrides,
        ];
    }

    private function product(): Product
    {
        return Product::factory()->for($this->user)->create();
    }

    public function test_stock_is_saved_and_kept_when_left_out(): void
    {
        $this->postJson('/api/v1/products', $this->payload())->assertCreated()->assertJsonPath('data.stock', 0);
        $id = $this->postJson('/api/v1/products', $this->payload(['stock' => 7]))
            ->assertCreated()
            ->assertJsonPath('data.stock', 7)
            ->json('data.id');

        $this->putJson("/api/v1/products/{$id}", $this->payload())->assertOk()->assertJsonPath('data.stock', 7);
        $this->putJson("/api/v1/products/{$id}", $this->payload(['stock' => 0]))->assertJsonPath('data.stock', 0);

        foreach ([-1, 1.5, null, 'many', 1000001] as $stock) {
            $this->putJson("/api/v1/products/{$id}", $this->payload(['stock' => $stock]))
                ->assertOnlyJsonValidationErrors('stock');
        }
    }

    public function test_variants_can_be_added_changed_and_removed(): void
    {
        $response = $this->postJson('/api/v1/products', $this->payload(['stock' => 99, 'variants' => [
            ['name' => 'Red', 'sku' => 'R', 'price' => 550.5, 'stock' => 3],
            ['name' => 'Blue', 'sku' => 'B', 'stock' => 4],
        ]]))
            ->assertCreated()
            ->assertJsonPath('data.stock', 7)
            ->assertJsonPath('data.variants.0.price', 550.5)
            ->assertJsonPath('data.variants.1.price', null);
        $uri = '/api/v1/products/' . $response->json('data.id');
        [$red, $blue] = $response->json('data.variants.*.id');

        $this->putJson($uri, $this->payload(['stock' => 50]))
            ->assertJsonPath('data.stock', 7)
            ->assertJsonCount(2, 'data.variants');

        $this->putJson($uri, $this->payload(['variants' => [
            ['id' => $red, 'name' => 'Red', 'sku' => 'B', 'stock' => 1],
            ['id' => $blue, 'name' => 'Blue', 'sku' => 'R', 'stock' => 1],
            ['name' => 'Green', 'stock' => 5],
        ]]))
            ->assertOk()
            ->assertJsonPath('data.stock', 7)
            ->assertJsonPath('data.variants.0', ['id' => $red, 'name' => 'Red', 'sku' => 'B', 'price' => null, 'stock' => 1])
            ->assertJsonPath('data.variants.1.sku', 'R')
            ->assertJsonPath('data.variants.2.name', 'Green');

        $this->putJson($uri, $this->payload(['variants' => [['id' => $blue, 'name' => 'Blue', 'sku' => 'R', 'stock' => 2]]]))
            ->assertJsonPath('data.variants.*.id', [$blue])
            ->assertJsonPath('data.variants.0.sku', 'R')
            ->assertJsonPath('data.stock', 2);

        $this->putJson($uri, $this->payload(['stock' => 9, 'variants' => []]))
            ->assertJsonPath('data.variants', [])
            ->assertJsonPath('data.stock', 9);
    }

    public function test_invalid_variants_are_rejected(): void
    {
        $other = $this->product();
        $foreign = $other->variants()->create(['name' => 'Other', 'sku' => 'TAKEN', 'stock' => 1]);
        $valid = ['name' => 'Red', 'stock' => 1];

        $cases = [
            [['x'], 'variants.0'],
            [[['stock' => 1]], 'variants.0.name'],
            [[['name' => ['a'], 'stock' => 1]], 'variants.0.name'],
            [[['name' => 'Red']], 'variants.0.stock'],
            [[[...$valid, 'price' => -1]], 'variants.0.price'],
            [[[...$valid, 'sku' => ['a']]], 'variants.0.sku'],
            [[[...$valid, 'sku' => 'TAKEN']], 'variants.0.sku'],
            [[[...$valid, 'id' => $foreign->id]], 'variants.0.id'],
            [[$valid, ['name' => 'red', 'stock' => 1]], 'variants.1.name'],
            [[[...$valid, 'sku' => 'A'], ['name' => 'Blue', 'sku' => 'a', 'stock' => 1]], 'variants.1.sku'],
        ];

        foreach ($cases as [$variants, $field]) {
            $this->postJson('/api/v1/products', $this->payload(['variants' => $variants]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors($field);
        }

        $this->assertDatabaseCount('products', 1);
    }

    public function test_images_can_be_added_and_deleted(): void
    {
        $product = $this->product();
        $uri = "/api/v1/products/{$product->id}/images";

        $response = $this->post($uri, ['images' => [
            UploadedFile::fake()->image('a.jpg'),
            UploadedFile::fake()->image('b.png'),
        ]])->assertCreated()->assertJsonCount(2, 'data.images');

        [$first, $second] = $product->images()->get();
        Storage::disk(ProductImage::DISK)->assertExists([$first->path, $second->path]);
        $this->assertStringEndsWith("/storage/{$first->path}", $response->json('data.images.0.url'));

        $this->deleteJson("{$uri}/{$first->id}")->assertOk()->assertJsonPath('data.images.*.id', [$second->id]);
        Storage::disk(ProductImage::DISK)->assertMissing($first->path);
        $this->deleteJson("{$uri}/{$first->id}")->assertNotFound();

        $this->deleteJson("/api/v1/products/{$product->id}")->assertOk();
        Storage::disk(ProductImage::DISK)->assertMissing($second->path);
        $this->assertDatabaseEmpty('product_images');
    }

    public function test_invalid_images_are_rejected(): void
    {
        $uri = "/api/v1/products/{$this->product()->id}/images";

        $this->post($uri)->assertJsonValidationErrors('images');
        foreach ([
            UploadedFile::fake()->create('shell.php', 1, 'application/x-php'),
            UploadedFile::fake()->create('logo.svg', 1, 'image/svg+xml'),
            UploadedFile::fake()->image('large.jpg')->size(2049),
        ] as $file) {
            $this->post($uri, ['images' => [$file]])->assertUnprocessable()->assertJsonValidationErrors('images.0');
        }

        $images = array_map(fn (int $i): UploadedFile => UploadedFile::fake()->image("{$i}.jpg", 1, 1), range(1, 8));
        $this->post($uri, ['images' => $images])->assertCreated();
        $this->post($uri, ['images' => [$images[0]]])->assertJsonValidationErrors('images');
        $this->assertDatabaseCount('product_images', 8);
    }

    public function test_only_the_owner_or_an_admin_can_change_images(): void
    {
        $product = Product::factory()->for(User::factory())->create();
        $image = $product->images()->create(['path' => 'products/a.jpg']);
        $uri = "/api/v1/products/{$product->id}/images";

        $this->post($uri, ['images' => [UploadedFile::fake()->image('a.jpg')]])->assertForbidden();
        $this->deleteJson("{$uri}/{$image->id}")->assertForbidden();
        $this->assertSame([], Storage::disk(ProductImage::DISK)->allFiles());

        $own = $this->product();
        $this->deleteJson("/api/v1/products/{$own->id}/images/{$image->id}")->assertNotFound();
        $this->assertModelExists($image);
    }

    public function test_admin_form_saves_stock_variants_and_images(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'web');

        $this->post('/admin/products', $this->payload([
            'stock' => 0,
            'variants' => [3 => ['id' => '', 'name' => 'Red', 'sku' => 'R', 'price' => '', 'stock' => '4']],
            'images' => [UploadedFile::fake()->image('a.jpg')],
        ]))->assertRedirect('/admin/products')->assertSessionHasNoErrors();

        $product = Product::query()->sole();
        $image = $product->images()->sole();
        $this->assertSame(4, $product->stock);
        $this->get('/admin/products')->assertOk()->assertSee($image->path)->assertSee('1 variant');
        $this->get("/admin/products/{$product->id}/edit")->assertOk()->assertSee($image->path)->assertSee('value="Red"', false);

        $this->put("/admin/products/{$product->id}", $this->payload([
            'stock' => 2,
            'variants' => '',
            'remove_images' => [(string) $image->id],
            'images' => [UploadedFile::fake()->image('b.jpg')],
        ]))->assertRedirect('/admin/products')->assertSessionHasNoErrors();

        $this->assertDatabaseEmpty('product_variants');
        $this->assertSame(2, $product->refresh()->stock);
        $this->assertNotSame($image->id, $product->images()->sole()->id);
        Storage::disk(ProductImage::DISK)->assertMissing($image->path);
    }

    public function test_admin_form_keeps_variants_after_a_validation_error(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'web')
            ->from('/admin/products/create')
            ->post('/admin/products', $this->payload(['variants' => [['name' => 'Kept variant', 'stock' => '-1']]]))
            ->assertRedirect('/admin/products/create');

        $this->get('/admin/products/create')
            ->assertOk()
            ->assertSee('Kept variant')
            ->assertSee('The variant stock field must be between');
    }
}

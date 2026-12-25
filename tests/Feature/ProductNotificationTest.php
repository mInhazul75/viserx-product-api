<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\Product\ProductNotificationData;
use App\Jobs\ProductCreatedJob;
use App\Jobs\ProductUpdatedJob;
use App\Mail\ProductCreatedMail;
use App\Mail\ProductUpdatedMail;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

class ProductNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authenticate(User::factory()->admin()->create());
    }

    public function test_creating_a_product_queues_a_created_job(): void
    {
        Queue::fake();

        $id = $this->createProduct()->json('data.id');

        Queue::assertCount(1);
        Queue::assertPushed(ProductCreatedJob::class, fn (ProductCreatedJob $job): bool => $job->product->id === $id);
    }

    public function test_updating_a_product_queues_an_updated_job(): void
    {
        Queue::fake();
        $product = Product::factory()->create();

        $this->putJson("/api/v1/products/{$product->id}", [
            'name' => 'Renamed',
            'price' => 5,
            'category_id' => $product->category_id,
        ])->assertOk();

        Queue::assertCount(1);
        Queue::assertPushed(
            ProductUpdatedJob::class,
            fn (ProductUpdatedJob $job): bool => $job->product->name === 'Renamed',
        );
    }

    public function test_database_worker_sends_the_email(): void
    {
        config(['queue.default' => 'database']);
        Mail::fake();

        $this->createProduct()->assertCreated();
        $this->assertDatabaseCount('jobs', 1);
        Mail::assertNothingSent();

        $this->artisan('queue:work', ['--once' => true])->assertSuccessful();

        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
        Mail::assertSent(
            ProductCreatedMail::class,
            fn (ProductCreatedMail $mail): bool => $mail->hasTo('notifications@example.test'),
        );
    }

    public function test_job_without_a_recipient_is_recorded_as_failed(): void
    {
        config(['queue.default' => 'database', 'notifications.product_recipient' => null]);
        Mail::fake();

        $this->createProduct()->assertCreated();
        $this->artisan('queue:work', ['--once' => true]);

        $this->assertDatabaseCount('failed_jobs', 1);
        Mail::assertNothingSent();
    }

    public function test_queue_failure_does_not_break_the_request(): void
    {
        $this->mock(Dispatcher::class)
            ->shouldReceive('dispatch')
            ->once()
            ->andThrow(new RuntimeException('Queue unavailable'));

        $this->createProduct()->assertCreated()->assertJsonPath('success', true);

        $this->assertDatabaseHas('products', ['name' => 'Laptop']);
    }

    public function test_emails_contain_escaped_product_information(): void
    {
        $product = Product::factory()
            ->for(Category::factory()->state(['name' => 'Electronics']))
            ->create(['name' => '<b>Laptop</b>', 'price' => 75000]);
        $data = ProductNotificationData::fromProduct($product);

        foreach (['created' => new ProductCreatedMail($data), 'updated' => new ProductUpdatedMail($data)] as $verb => $mail) {
            $mail->assertHasSubject("Product {$verb}: <b>Laptop</b>");
            $mail->assertSeeInHtml("A product has been {$verb}");
            $mail->assertSeeInHtml('<b>Laptop</b>');
            $mail->assertDontSeeInHtml('<b>Laptop</b>', false);
            $mail->assertSeeInHtml('75000.00');
            $mail->assertSeeInHtml('Electronics');
            $mail->assertSeeInText('75000.00');
        }
    }

    private function createProduct(): TestResponse
    {
        return $this->postJson('/api/v1/products', [
            'name' => 'Laptop',
            'price' => 75000,
            'category_id' => Category::factory()->create()->id,
        ]);
    }
}

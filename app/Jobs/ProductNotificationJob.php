<?php

declare(strict_types=1);

namespace App\Jobs;

use App\DTOs\Product\ProductNotificationData;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

abstract class ProductNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public array $backoff = [10, 60];

    public function __construct(public ProductNotificationData $product)
    {
    }

    public function handle(Mailer $mailer): void
    {
        $recipient = config('notifications.product_recipient');

        if (empty($recipient)) {
            $this->fail(new RuntimeException('PRODUCT_NOTIFICATION_EMAIL is not configured.'));

            return;
        }

        $mailer->to($recipient)->send($this->mailable());
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Product notification failed.', [
            'job' => static::class,
            'product_id' => $this->product->id,
            'error' => $exception?->getMessage(),
        ]);
    }

    abstract protected function mailable(): Mailable;
}

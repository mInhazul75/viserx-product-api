<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Mail\ProductCreatedMail;

class ProductCreatedJob extends ProductNotificationJob
{
    protected function mailable(): ProductCreatedMail
    {
        return new ProductCreatedMail($this->product);
    }
}

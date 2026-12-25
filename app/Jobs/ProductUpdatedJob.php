<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Mail\ProductUpdatedMail;

class ProductUpdatedJob extends ProductNotificationJob
{
    protected function mailable(): ProductUpdatedMail
    {
        return new ProductUpdatedMail($this->product);
    }
}

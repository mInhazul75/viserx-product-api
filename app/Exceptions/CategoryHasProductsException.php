<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Throwable;

class CategoryHasProductsException extends ConflictHttpException
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct(
            'This category cannot be deleted because it still has products. Move or delete them first.',
            $previous,
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Interfaces\Repositories\CategoryRepositoryInterface;
use App\Interfaces\Repositories\ProductRepositoryInterface;
use App\Interfaces\Repositories\UserRepositoryInterface;

class DashboardService
{
    public const LOW_STOCK = 10;

    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly CategoryRepositoryInterface $categories,
        private readonly UserRepositoryInterface $users,
    ) {
    }

    public function summary(): array
    {
        return [
            'productCount' => $this->products->count(),
            'categoryCount' => $this->categories->count(),
            'userCount' => $this->users->count(),
            'totalStock' => $this->products->totalStock(),
            'lowStockCount' => $this->products->countStockBetween(1, self::LOW_STOCK),
            'outOfStockCount' => $this->products->countStockBetween(0, 0),
            'lowStockProducts' => $this->products->lowStock(self::LOW_STOCK, 10),
            'lowStockLimit' => self::LOW_STOCK,
        ];
    }
}

<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            'Electronics' => [
                ['Business Laptop 14"', 'Lightweight laptop with 16 GB RAM and 512 GB SSD', 75000],
                ['Wireless Noise-Cancelling Headphones', 'Over-ear headphones with 30-hour battery life', 18500],
                ['4K Monitor 27"', 'IPS display with USB-C power delivery', 42000],
                ['Mechanical Keyboard', 'Hot-swappable keyboard with tactile switches', 8900],
            ],
            'Home & Kitchen' => [
                ['Stainless Steel Electric Kettle', '1.7 litre kettle with automatic shut-off', 2450],
                ['Air Fryer 5L', 'Digital air fryer with eight presets', 11900],
                ['Ceramic Dinner Set', '16-piece dinner set for four people', 5600],
            ],
            'Books' => [
                ['Clean Code', 'A handbook of agile software craftsmanship by Robert C. Martin', 3200],
                ['Designing Data-Intensive Applications', 'Principles of reliable data systems by Martin Kleppmann', 4100],
            ],
            'Sports & Outdoors' => [
                ['Yoga Mat 6mm', 'Non-slip exercise mat with carrying strap', 1650],
                ['Two-Person Camping Tent', 'Waterproof tent with a quick-pitch frame', 9800],
            ],
            'Office Supplies' => [
                ['Ergonomic Office Chair', 'Adjustable lumbar support with mesh back', 21500],
                ['A5 Dotted Notebook', '160 pages of 100 gsm paper', 480.50],
            ],
        ];

        foreach ($products as $categoryName => $items) {
            $category = Category::query()->where('name', $categoryName)->firstOrFail();

            foreach ($items as [$name, $description, $price]) {
                $product = Product::query()->updateOrCreate(
                    ['name' => $name, 'category_id' => $category->id],
                    ['description' => $description, 'price' => $price],
                );

                if ($product->wasRecentlyCreated) {
                    $product->update(['stock' => 25]);
                }
            }
        }
    }
}

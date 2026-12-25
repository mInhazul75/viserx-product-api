<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Electronics' => 'Computers, phones and accessories',
            'Home & Kitchen' => 'Appliances and everyday household items',
            'Books' => 'Printed books across all genres',
            'Sports & Outdoors' => 'Fitness, camping and sports equipment',
            'Office Supplies' => 'Stationery and office furniture',
        ];

        foreach ($categories as $name => $description) {
            Category::query()->updateOrCreate(['name' => $name], ['description' => $description]);
        }
    }
}

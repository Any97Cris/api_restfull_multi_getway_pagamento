<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['name' => 'Basic Plan', 'amount' => 2999],
            ['name' => 'Pro Plan', 'amount' => 9999],
            ['name' => 'Enterprise Plan', 'amount' => 49999],
            ['name' => 'Add-on: Extra Storage (10GB)', 'amount' => 999],
            ['name' => 'Add-on: Priority Support', 'amount' => 4999],
        ];

        foreach ($products as $product) {
            Product::firstOrCreate(
                ['name' => $product['name']],
                $product
            );
        }
    }
}

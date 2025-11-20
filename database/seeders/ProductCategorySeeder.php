<?php

namespace Database\Seeders;

use App\Models\ProductCategory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Ramsey\Uuid\Uuid;

class ProductCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Add your product categories here
        ProductCategory::create([
            "uuid" => Uuid::uuid4(),
            "name" => "Category 1",
        ]);
        ProductCategory::create([
            "uuid" => Uuid::uuid4(),
            "name" => "Category 2",
        ]);
        ProductCategory::create([
            "uuid" => Uuid::uuid4(),
            "name" => "Category 3",
        ]);
        ProductCategory::create([
            "uuid" => Uuid::uuid4(),
            "name" => "Special Items",
        ]);
        ProductCategory::create([
            "uuid" => Uuid::uuid4(),
            "name" => "Seasonal",
        ]);
    }
}

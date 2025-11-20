<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Ramsey\Uuid\Uuid;

class PaymentMethodSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        PaymentMethod::create([
            "uuid" => Uuid::uuid4(),
            "name" => "Bank Transfer",
            "fl_active" => 1,
        ]);

        PaymentMethod::create([
            "uuid" => Uuid::uuid4(),
            "name" => "QRIS",
            "fl_active" => 1,
        ]);
    }
}

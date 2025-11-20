<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Ramsey\Uuid\Uuid;

class BranchSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Branch::create([
            "uuid" => Uuid::uuid4(),
            "name" => "Main Branch",
            "address" => "123 Main Street, City Center, Your City 12345",
            "fl_active" => "1",
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Ramsey\Uuid\Uuid;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Super Admin user
        $user = User::create([
            "uuid" => Uuid::uuid4(),
            "branch" => "1",
            "name" => "Super Admin",
            "address" => "123 Main Street",
            "phone" => "6281234567890",
            "email" => "superadmin@example.com",
            "email_verified_at" => now(),
            "phone_verified_at" => now(),
            "dob" => "1990-01-01",
            "gender" => "L",
            "image" => null,
            "password" => Hash::make('password'),
          ]);
        $user->assignRole('Super Admin');

        // Admin user
        $user = User::create([
            "uuid" => Uuid::uuid4(),
            "branch" => "1",
            "name" => "Admin User",
            "address" => "456 Admin Street",
            "phone" => "6281234567891",
            "email" => "admin@example.com",
            "email_verified_at" => now(),
            "phone_verified_at" => now(),
            "dob" => "1995-01-02",
            "gender" => "L",
            "image" => null,
            "password" => Hash::make('password'),
          ]);
        $user->assignRole('Admin');

        // Sales user
        $user = User::create([
            "uuid" => Uuid::uuid4(),
            "branch" => "1",
            "name" => "Sales User",
            "address" => "789 Sales Street",
            "phone" => "6281234567892",
            "email" => "sales@example.com",
            "email_verified_at" => now(),
            "phone_verified_at" => now(),
            "dob" => "2000-01-02",
            "gender" => "L",
            "image" => null,
            "password" => Hash::make('password'),
          ]);
        $user->assignRole('Sales');

    }
}

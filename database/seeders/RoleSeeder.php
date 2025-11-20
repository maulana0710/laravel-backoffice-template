<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public $arr = [
        ['name' => 'Super Admin', 'guard_name' => 'api'],
        ['name' => 'Admin', 'guard_name' => 'api'],
        ['name' => 'Admin Shopee', 'guard_name' => 'api'],
        ['name' => 'Sales', 'guard_name' => 'api'],
    ];

    public function run(): void
    {
        foreach($this->arr as $item) {
            Role::create($item);
        }
    }
}

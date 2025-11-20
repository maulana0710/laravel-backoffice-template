<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Laravel\Sanctum\Sanctum;
use Ramsey\Uuid\Uuid;

class OrderControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function test_can_get_orders()
    {
        // Persiapan Data
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $branch = Branch::create([
            'uuid' => Uuid::uuid4()->toString(),
            'name' => $this->faker->company,
            'address' => $this->faker->address,
            'province' => $this->faker->city,
            'city' => $this->faker->city,
            'district' => $this->faker->city,
            'village' => $this->faker->city,
            'fl_active' => $this->faker->boolean,
        ]);

        $productCategory = ProductCategory::create([
            'uuid' => Uuid::uuid4()->toString(),
            'name' => $this->faker->word,
        ]);

        $product = Product::create([
            'uuid' => Uuid::uuid4()->toString(),
            'name' => $this->faker->word,
            'description' => $this->faker->sentence,
            'price' => $this->faker->randomFloat(2, 10, 100),
            'product_category' => $productCategory->id,
        ]);

        $customer = Customer::factory()->create();

        $customerAddress = CustomerAddress::factory()->create([
            'customer_id' => $customer->id,
        ]);

        $order = Order::create([
            'uuid' => Uuid::uuid4()->toString(),
            'user_id' => $user->id,
            'branch_id' => $branch->id,
            'order_number' => 'ORD-' . time(),
            'total_amount' => 0,
            'customer_id' => $customer->id,
            'customer_address_id' => $customerAddress->id,
        ]);

        OrderDetail::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => $product->price,
        ]);

        // Kirim Permintaan
        $response = $this->getJson('/api/v1/app/order');

        // Assert Respons
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'data' => [
                        '*' => [
                            'id',
                            'user_id',
                            'branch_id',
                            'order_number',
                            'total_amount',
                            'customer_id',
                            'customer_address_id',
                            'created_at',
                            'updated_at',
                            'customer' => [
                                'id',
                                'name',
                                'phone',
                                'email',
                            ],
                            'customer_address' => [
                                'id',
                                'address',
                                'province',
                                'city',
                            ],
                            'branch' => [
                                'id',
                                'name',
                            ],
                            'order_details' => [
                                '*' => [
                                    'product' => [
                                        'id',
                                        'name',
                                        'price',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ]);

        // Assert Data di Database
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'user_id' => $user->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'customer_address_id' => $customerAddress->id,
        ]);
    }
    
    public function test_can_create_order()
    {
        // Persiapan Data
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Buat Branch secara manual
        $branch = Branch::create([
            'uuid' => Uuid::uuid4()->toString(),
            'name' => $this->faker->company,
            'address' => $this->faker->address,
            'province' => $this->faker->city,
            'city' => $this->faker->city,
            'district' => $this->faker->city,
            'village' => $this->faker->city,
            'fl_active' => $this->faker->randomDigit(),,
        ]);

        // Buat ProductCategory secara manual
        $productCategory = ProductCategory::create([
            'uuid' => Uuid::uuid4()->toString(),
            'name' => $this->faker->word,
        ]);

        // Buat Product
        $product = Product::create([
            'uuid' => Uuid::uuid4()->toString(),
            'name' => $this->faker->word,
            'description' => $this->faker->sentence,
            'price' => $this->faker->randomFloat(2, 10, 100),
            'product_category' => $productCategory->id,
        ]);

        $customerData = [
            'name' => $this->faker->name,
            'phone' => $this->faker->phoneNumber,
            'email' => $this->faker->safeEmail,
            'dob' => $this->faker->date(),
            'gender' => $this->faker->randomElement(['male', 'female']),
        ];

        $customerAddressData = [
            'province' => $this->faker->city,
            'city' => $this->faker->city,
            'districts' => $this->faker->city,
            'village' => $this->faker->city,
            'postcode' => $this->faker->postcode,
            'address' => $this->faker->address,
        ];

        $orderItems = [
            [
                'product_id' => $product->id,
                'quantity' => $this->faker->numberBetween(1, 5),
            ],
        ];

        // Kirim Permintaan
        $response = $this->postJson('/api/v1/app/order', [
            'branch_id' => $branch->id,
            'order_items' => $orderItems,
            'customer' => $customerData,
            'customer_address' => $customerAddressData,
        ]);

        // Assert Respons
        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'user_id',
                    'branch_id',
                    'order_number',
                    'total_amount',
                    'customer_id',
                    'customer_address_id',
                    'created_at',
                    'updated_at',
                ],
            ]);

        // Assert Data di Database
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'branch_id' => $branch->id,
        ]);

        $this->assertDatabaseHas('order_details', [
            'order_id' => $response->json('data.id'),
            'product_id' => $product->id,
            'quantity' => $orderItems[0]['quantity'],
        ]);

        $this->assertDatabaseHas('customers', [
            'phone' => $customerData['phone'],
        ]);

        $this->assertDatabaseHas('customer_addresses', [
            'address' => $customerAddressData['address'],
        ]);
    }

    public function test_create_order_with_existing_customer()
    {
        // Persiapan Data
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Buat Branch secara manual
        $branch = Branch::create([
            'uuid' => Uuid::uuid4()->toString(),
            'name' => $this->faker->company,
            'address' => $this->faker->address,
            'province' => $this->faker->city,
            'city' => $this->faker->city,
            'district' => $this->faker->city,
            'village' => $this->faker->city,
            'fl_active' => $this->faker->boolean,
        ]);

        // Buat ProductCategory secara manual
        $productCategory = ProductCategory::create([
            'uuid' => Uuid::uuid4()->toString(),
            'name' => $this->faker->word,
        ]);

        // Buat Product
        $product = Product::create([
            'uuid' => Uuid::uuid4()->toString(),
            'name' => $this->faker->word,
            'description' => $this->faker->sentence,
            'price' => $this->faker->randomFloat(2, 10, 100),
            'product_category' => $productCategory->id,
        ]);

        $customer = Customer::factory()->create();

        $customerAddressData = [
            'province' => $this->faker->city,
            'city' => $this->faker->city,
            'districts' => $this->faker->city,
            'village' => $this->faker->city,
            'postcode' => $this->faker->postcode,
            'address' => $this->faker->address,
        ];

        $orderItems = [
            [
                'product_id' => $product->id,
                'quantity' => $this->faker->numberBetween(1, 5),
            ],
        ];

        // Kirim Permintaan
        $response = $this->postJson('/api/v1/app/order', [
            'branch_id' => $branch->id,
            'order_items' => $orderItems,
            'customer' => $customer->toArray(),
            'customer_address' => $customerAddressData,
        ]);

        // Assert Respons
        $response->assertStatus(201);

        // Assert Data di Database
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
        ]);
    }

    public function test_create_order_validation_error()
    {
        // Persiapan Data
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Kirim Permintaan dengan Data Tidak Valid
        $response = $this->postJson('/api/v1/app/order', []);

        // Assert Respons
        $response->assertStatus(422);
    }
}
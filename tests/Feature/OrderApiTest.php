<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderContent;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\WithFaker;

class OrderApiTest extends ApiTestCase
{
    public function test_checkout_creates_order_and_order_contents(): void
    {
        $user = User::factory()->create();
        \Laravel\Passport\Passport::actingAs($user);

        $product = new Product();
        $product->Name = 'Food';
        $product->price = 9.50;
        $product->stock = 100;
        $product->type = 'Dog';
        $product->image = 'images/food.jpg';
        $product->save();

        $payload = [
            'UserID' => $user->id,
            'status' => 'pending',
            'TotalPrice' => 19.00,
            'products' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                ],
            ],
        ];

        $response = $this->post('/api/checkout', $payload);
        $response->assertCreated();

        $this->assertDatabaseCount('orders', 1);

        $order = Order::firstOrFail();
        $this->assertDatabaseHas('order_contents', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }
}


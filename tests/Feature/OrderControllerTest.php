<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user, 'api');
});

test('user can create order with items', function (): void {
    $product = Product::factory()->create(['price' => 100.00]);

    $response = $this->postJson('/api/v1/orders', [
        'items' => [
            ['product_id' => $product->id, 'quantity' => 2],
        ],
    ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => ['id', 'status', 'total_amount', 'items'],
        ]);

    $this->assertDatabaseHas('orders', [
        'user_id' => $this->user->id,
        'status' => OrderStatus::PENDING,
    ]);
});

test('user can list their orders', function (): void {
    $product = Product::factory()->create();

    Order::factory()
        ->count(3)
        ->for($this->user)
        ->has(OrderItem::factory()->for($product), 'orderItems')
        ->create();

    $response = $this->getJson('/api/v1/orders');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'data',
        ]);
});

test('user can filter orders by pending status', function (): void {
    $product = Product::factory()->create();

    Order::factory()
        ->for($this->user)
        ->has(OrderItem::factory()->for($product), 'orderItems')
        ->create(['status' => OrderStatus::PENDING]);

    Order::factory()
        ->for($this->user)
        ->has(OrderItem::factory()->for($product), 'orderItems')
        ->create(['status' => OrderStatus::CONFIRMED]);

    $response = $this->getJson('/api/v1/orders?status='.OrderStatus::PENDING->value);

    $response->assertStatus(200);
});

test('user can filter orders by confirmed status', function (): void {
    $product = Product::factory()->create();

    Order::factory()
        ->for($this->user)
        ->has(OrderItem::factory()->for($product), 'orderItems')
        ->create(['status' => OrderStatus::CONFIRMED]);

    $response = $this->getJson('/api/v1/orders?status='.OrderStatus::CONFIRMED->value);

    $response->assertStatus(200);
});

test('user can filter orders by cancelled status', function (): void {
    $product = Product::factory()->create();

    Order::factory()
        ->for($this->user)
        ->has(OrderItem::factory()->for($product), 'orderItems')
        ->create(['status' => OrderStatus::CANCELLED]);

    $response = $this->getJson('/api/v1/orders?status='.OrderStatus::CANCELLED->value);

    $response->assertStatus(200);
});

test('user can view single order', function (): void {
    $product = Product::factory()->create(['name' => 'Test Product']);

    $order = Order::factory()
        ->for($this->user)
        ->create();

    OrderItem::factory()
        ->for($order)
        ->for($product)
        ->create(['quantity' => 2]);

    $order->updateTotalAmount();

    $response = $this->getJson("/api/v1/orders/{$order->id}");

    $response->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'data' => [
                'id',
                'status',
                'total_amount',
                'items',
            ],
        ]);
});

test('user can update order', function (): void {
    $product1 = Product::factory()->create();
    $product2 = Product::factory()->create();

    $order = Order::factory()
        ->for($this->user)
        ->create();

    OrderItem::factory()->for($order)->for($product1)->create();

    $response = $this->putJson("/api/v1/orders/{$order->id}", [
        'items' => [
            ['product_id' => $product2->id, 'quantity' => 3],
        ],
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'message' => 'Order updated successfully',
        ]);
});

test('user can delete order without payments', function (): void {
    $product = Product::factory()->create();

    $order = Order::factory()
        ->for($this->user)
        ->has(OrderItem::factory()->for($product), 'orderItems')
        ->create();

    $response = $this->deleteJson("/api/v1/orders/{$order->id}");

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'message' => 'Order deleted successfully',
        ]);

    $this->assertDatabaseMissing('orders', ['id' => $order->id]);
});

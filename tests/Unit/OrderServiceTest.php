<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Service\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->service = new OrderService;
});

it('creates order with single item', function (): void {
    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 100.00]);

    $order = $this->service->createOrder($user->id, [
        ['product_id' => $product->id, 'quantity' => 2],
    ]);

    expect($order)->toBeInstanceOf(Order::class)
        ->and($order->user_id)->toBe($user->id)
        ->and($order->status)->toBe(OrderStatus::PENDING)
        ->and($order->total_amount)->toBe(200)
        ->and($order->orderItems)->toHaveCount(1);
});

it('creates order with multiple items', function (): void {
    $user = User::factory()->create();
    $product1 = Product::factory()->create(['price' => 50.00]);
    $product2 = Product::factory()->create(['price' => 75.00]);

    $order = $this->service->createOrder($user->id, [
        ['product_id' => $product1->id, 'quantity' => 2],
        ['product_id' => $product2->id, 'quantity' => 1],
    ]);

    expect($order->orderItems)->toHaveCount(2)
        ->and($order->total_amount)->toBe(175);
});

it('calculates total amount correctly', function (): void {
    $user = User::factory()->create();
    $product = Product::factory()->create(['price' => 150.00]);

    $order = $this->service->createOrder($user->id, [
        ['product_id' => $product->id, 'quantity' => 3],
    ]);

    expect($order->total_amount)->toBe(450);
});

it('updates order items', function (): void {
    $user = User::factory()->create();
    $product1 = Product::factory()->create(['price' => 50.00]);
    $product2 = Product::factory()->create(['price' => 100.00]);

    $order = Order::factory()->for($user)->create();
    OrderItem::factory()->for($order)->for($product1)->create(['quantity' => 1]);

    $updatedOrder = $this->service->updateOrder($order, [
        'items' => [
            ['product_id' => $product2->id, 'quantity' => 2],
        ],
    ]);

    expect($updatedOrder->total_amount)->toBe(200)
        ->and($updatedOrder->orderItems)->toHaveCount(1);
});

it('replaces all items when updating', function (): void {
    $user = User::factory()->create();
    $product1 = Product::factory()->create();
    $product2 = Product::factory()->create();
    $product3 = Product::factory()->create();

    $order = Order::factory()->for($user)->create();
    OrderItem::factory()->for($order)->for($product1)->create();
    OrderItem::factory()->for($order)->for($product2)->create();

    $this->service->updateOrder($order, [
        'items' => [
            ['product_id' => $product3->id, 'quantity' => 1],
        ],
    ]);

    expect($order->fresh()->orderItems)->toHaveCount(1)
        ->and($order->fresh()->orderItems->first()->product_id)->toBe($product3->id);
});

it('returns true when order can be deleted', function (): void {
    $order = Order::factory()->create();

    $result = $this->service->canDeleteOrder($order);

    expect($result)->toBeTrue();
});

it('returns false when order has payments', function (): void {
    $order = Order::factory()->has(Payment::factory())->create();

    $result = $this->service->canDeleteOrder($order);

    expect($result)->toBeFalse();
});

it('deletes order and its items', function (): void {
    $product = Product::factory()->create();
    $order = Order::factory()->create();
    $item = OrderItem::factory()->for($order)->for($product)->create();

    $result = $this->service->deleteOrder($order);

    expect($result)->toBeTrue();
    $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    $this->assertDatabaseMissing('order_items', ['id' => $item->id]);
});

it('does not delete order when it has payments', function (): void {
    $order = Order::factory()->has(Payment::factory())->create();

    $result = $this->service->deleteOrder($order);

    expect($result)->toBeFalse();
    $this->assertDatabaseHas('orders', ['id' => $order->id]);
});

<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();
        $products = Product::all();
        $now = now();

        $orders = [];
        $orderItems = [];
        $orderIndex = 0;

        foreach ($users as $user) {
            $ordersCount = rand(1, 5);

            for ($i = 0; $i < $ordersCount; $i++) {
                $itemsCount = rand(1, 5);
                $totalAmount = 0;
                $tempOrderItems = [];

                for ($j = 0; $j < $itemsCount; $j++) {
                    $product = $products->random();
                    $quantity = rand(1, 5);
                    $price = (int) ($product->price * 100);
                    $subtotal = $price * $quantity;

                    $tempOrderItems[] = [
                        'order_index' => $orderIndex,
                        'product_id' => $product->id,
                        'price' => $price,
                        'quantity' => $quantity,
                        'subtotal' => $subtotal,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    $totalAmount += $subtotal;
                }

                $orders[] = [
                    'user_id' => $user->id,
                    'status' => OrderStatus::PENDING->value,
                    'total_amount' => $totalAmount,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $orderItems = array_merge($orderItems, $tempOrderItems);
                $orderIndex++;
            }
        }

        Order::insert($orders);

        $insertedOrders = Order::latest('id')->take(count($orders))->pluck('id')->toArray();

        foreach ($orderItems as &$item) {
            $item['order_id'] = $insertedOrders[$item['order_index']];
            unset($item['order_index']);
        }

        OrderItem::insert($orderItems);

    }
}

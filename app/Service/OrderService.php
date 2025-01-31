<?php

declare(strict_types=1);

namespace App\Service;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function createOrder(int $userId, array $items): Order
    {
        return DB::transaction(function () use ($userId, $items): Order {
            $order = Order::create([
                'user_id' => $userId,
                'status' => OrderStatus::PENDING,
                'total_amount' => 0,
            ]);
            $orderItems = [];
            $now = now();

            foreach ($items as $item) {
                $product = Product::findOrFail($item['product_id']);
                $quantity = $item['quantity'];
                $price = (int) ($product->price * 100);
                $subtotal = $price * $quantity;

                $orderItems[] = [
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'price' => $price,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            OrderItem::insert($orderItems);
            $order->updateTotalAmount();

            return $order->load(['orderItems.product', 'user']);
        });
    }

    public function updateOrder(Order $order, array $data): Order
    {
        return DB::transaction(function () use ($order, $data): Order {
            if (isset($data['status'])) {
                $order->update(['status' => $data['status']]);
            }

            if (isset($data['items'])) {
                $order->orderItems()->delete();
                $orderItems = [];
                $now = now();
                foreach ($data['items'] as $item) {
                    $product = Product::findOrFail($item['product_id']);
                    $quantity = $item['quantity'];
                    $price = (int) ($product->price * 100);
                    $subtotal = $price * $quantity;

                    $orderItems[] = [
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'price' => $price,
                        'quantity' => $quantity,
                        'subtotal' => $subtotal,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                OrderItem::insert($orderItems);
                $order->updateTotalAmount();
            }

            return $order->refresh()->load(['orderItems.product', 'user']);
        });
    }

    public function canDeleteOrder(Order $order)
    {
        return $order->payments()->doesntExist();
    }

    public function deleteOrder(Order $order)
    {
        if (! $this->canDeleteOrder($order)) {
            return false;
        }

        return DB::transaction(function () use ($order) {
            $order->orderItems()->delete();

            return $order->delete();
        });
    }
}

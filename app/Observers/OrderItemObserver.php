<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\OrderItem;

class OrderItemObserver
{
    public function creating(OrderItem $orderItem): void
    {
        $orderItem->subtotal = ((float) $orderItem->price) * $orderItem->quantity;
    }

    public function updating(OrderItem $orderItem): void
    {
        if ($orderItem->isDirty(['price', 'quantity'])) {
            $orderItem->subtotal = ((float) $orderItem->price) * $orderItem->quantity;
        }
    }

    public function created(OrderItem $orderItem): void
    {
        $this->updateOrderTotal($orderItem);
    }

    public function updated(OrderItem $orderItem): void
    {
        $this->updateOrderTotal($orderItem);
    }

    public function deleted(OrderItem $orderItem): void
    {
        $this->updateOrderTotal($orderItem);
    }

    private function updateOrderTotal(OrderItem $orderItem): void
    {
        $orderItem->order?->updateTotalAmount();
    }
}

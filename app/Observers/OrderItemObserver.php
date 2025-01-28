<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\OrderItem;

class OrderItemObserver
{
    public function creating(OrderItem $orderItem)
    {
        $orderItem->subtotal = ((float) $orderItem->price) * $orderItem->quantity;
    }

    public function updating(OrderItem $orderItem)
    {
        if ($orderItem->isDirty(['price', 'quantity'])) {
            $orderItem->subtotal = ((float) $orderItem->price) * $orderItem->quantity;
        }
    }

    public function created(OrderItem $orderItem)
    {
        $this->updateOrderTotal($orderItem);
    }

    public function updated(OrderItem $orderItem)
    {
        $this->updateOrderTotal($orderItem);
    }

    public function deleted(OrderItem $orderItem)
    {
        $this->updateOrderTotal($orderItem);
    }

    private function updateOrderTotal(OrderItem $orderItem)
    {
        $orderItem->order?->updateTotalAmount();
    }
}

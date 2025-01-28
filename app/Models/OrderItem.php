<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\OrderItemObserver;
use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy(OrderItemObserver::class)]
class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'price',
        'quantity',
        'subtotal',
    ];

    protected function price()
    {
        return Attribute::make(
            get: fn (int $value): int|float => $value / 100,
            set: fn (float $value): int => (int) ($value * 100),
        );
    }

    protected function subtotal()
    {
        return Attribute::make(
            get: fn (int $value): int|float => $value / 100,
            set: fn (float $value): int => (int) ($value * 100),
        );
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentGateway;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'status',
        'total_amount',
    ];

    protected $casts = [
        'status' => OrderStatus::class,
    ];

    protected function totalAmount()
    {
        return Attribute::make(
            get: fn(int $value): int|float => $value / 100,
            set: fn(float $value): int => (int)($value * 100),
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function updateTotalAmount()
    {
        $this->attributes['total_amount'] = $this->orderItems()->sum('subtotal');
        $this->save();
    }

    public function payments() : HasMany
    {
        return $this->hasMany(Payment::class);
    }
}

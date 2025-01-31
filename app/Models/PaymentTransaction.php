<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentGateway;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'payment_id',
        'transaction_type',
        'payment_gateway',
        'amount',
        'gateway_transaction_id',
        'status',
        'gateway_status',
        'gateway_response',
        'failure_reason',
        'processed_at',
    ];

    protected $casts = [
        'transaction_type' => TransactionType::class,
        'payment_gateway' => PaymentGateway::class,
        'status' => TransactionStatus::class,
        'gateway_response' => 'array',
        'processed_at' => 'datetime',
    ];

    protected function amount(): Attribute
    {
        return Attribute::make(
            get: fn (int $value): int|float => $value / 100,
            set: fn (float $value): int => (int) ($value * 100),
        );
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}

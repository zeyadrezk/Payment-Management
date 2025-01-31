<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentTransactionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'payment_id' => $this->payment_id,
            'transaction_type' => $this->transaction_type->value,
            'payment_gateway' => $this->payment_gateway->value,
            'amount' => $this->amount,
            'status' => $this->status,
            'gateway_transaction_id' => $this?->gateway_transaction_id,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

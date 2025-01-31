<?php

declare(strict_types=1);

namespace App\Service\Payment;

use App\Enums\PaymentGateway;

class PaymobGateway implements PaymentGatewayInterface
{
    /**
     * @return array<string, float|string|bool|null>
     */
    public function processPayment(float $amount, string $currency, array $paymentDetails = []): array
    {

        return [
            'success' => true,
            'transaction_id' => 'PAYMOB_'.uniqid(),
            'status' => 'completed',
            'amount' => $amount,
            'currency' => $currency,
            'gateway' => $this->getName(),
            'message' => 'Payment processed successfully via Paymob',
            'processed_at' => now()->toISOString(),
        ];
    }

    /**
     * @return array<string, float|string|bool|null>
     */
    public function refundPayment(string $transactionId, float $amount): array
    {
        return [
            'success' => true,
            'refund_id' => 'PAYMOB_REFUND_'.uniqid(),
            'original_transaction_id' => $transactionId,
            'status' => 'refunded',
            'amount' => $amount,
            'gateway' => $this->getName(),
            'message' => 'Refund processed successfully via Paymob',
            'processed_at' => now()->toISOString(),
        ];
    }

    public function getName(): string
    {
        return PaymentGateway::PAYMOB->value;
    }
}

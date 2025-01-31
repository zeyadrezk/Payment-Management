<?php

declare(strict_types=1);

namespace App\Service\Payment;

use App\Enums\PaymentGateway;

class StripeGateway implements PaymentGatewayInterface
{
    /**
     * @return array<string, mixed>
     */
    public function processPayment(float $amount, string $currency, array $paymentDetails = []): array
    {

        return [
            'success' => true,
            'transaction_id' => 'STRIPE_'.uniqid(),
            'status' => 'completed',
            'amount' => $amount,
            'currency' => $currency,
            'gateway' => $this->getName(),
            'message' => 'Payment processed successfully via Stripe',
            'card_last4' => $paymentDetails['card_last4'] ?? '4242',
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
            'refund_id' => 'STRIPE_REFUND_'.uniqid(),
            'original_transaction_id' => $transactionId,
            'status' => 'refunded',
            'amount' => $amount,
            'gateway' => $this->getName(),
            'message' => 'Refund processed successfully via Stripe',
            'processed_at' => now()->toISOString(),
        ];
    }

    public function getName(): string
    {
        return PaymentGateway::STRIPE->value;
    }
}

<?php

declare(strict_types=1);

namespace App\Service\Payment;

interface PaymentGatewayInterface
{
    public function processPayment(float $amount, string $currency, array $paymentDetails = []): array;

    public function refundPayment(string $transactionId, float $amount): array;

    public function getName(): string;
}

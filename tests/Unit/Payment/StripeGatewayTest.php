<?php

declare(strict_types=1);

use App\Enums\PaymentGateway;
use App\Service\Payment\StripeGateway;

beforeEach(function (): void {
    $this->gateway = new StripeGateway;
});

it('processes payment successfully', function (): void {
    $result = $this->gateway->processPayment(100.00, 'USD', []);

    expect($result)->toBeArray()
        ->and($result['success'])->toBeTrue()
        ->and($result['transaction_id'])->toBeString()
        ->and($result['transaction_id'])->toStartWith('STRIPE_')
        ->and($result['status'])->toBe('completed')
        ->and($result['amount'])->toBe(100.00)
        ->and($result['currency'])->toBe('USD')
        ->and($result['gateway'])->toBe(PaymentGateway::STRIPE->value)
        ->and($result['message'])->toBe('Payment processed successfully via Stripe')
        ->and($result['card_last4'])->toBe('4242')
        ->and($result['processed_at'])->toBeString();
});

it('processes payment with different currencies', function (string $currency): void {
    $result = $this->gateway->processPayment(75.00, $currency, []);

    expect($result['success'])->toBeTrue()
        ->and($result['currency'])->toBe($currency)
        ->and($result['amount'])->toBe(75.00);
})->with(['USD', 'EUR', 'GBP', 'CAD']);

it('processes payment with different amounts', function (float $amount): void {
    $result = $this->gateway->processPayment($amount, 'USD', []);

    expect($result['success'])->toBeTrue()
        ->and($result['amount'])->toBe($amount);
})->with([5.00, 25.99, 100.00, 500.50, 10000.00]);

it('processes payment with complete payment details', function (): void {
    $paymentDetails = [
        'card_last4' => '5678',
        'customer_email' => 'customer@example.com',
        'billing_address' => '123 Main St',
    ];

    $result = $this->gateway->processPayment(200.00, 'EUR', $paymentDetails);

    expect($result['success'])->toBeTrue()
        ->and($result['card_last4'])->toBe('5678')
        ->and($result['gateway'])->toBe(PaymentGateway::STRIPE->value);
});

it('generates unique transaction IDs', function (): void {
    $result1 = $this->gateway->processPayment(100.00, 'USD');
    $result2 = $this->gateway->processPayment(100.00, 'USD');

    expect($result1['transaction_id'])
        ->not->toBe($result2['transaction_id']);
});


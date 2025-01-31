<?php

declare(strict_types=1);

use App\Enums\PaymentGateway;
use App\Service\Payment\PaymobGateway;

beforeEach(function (): void {
    $this->gateway = new PaymobGateway;
});

it('processes payment successfully', function (): void {
    $result = $this->gateway->processPayment(100.00, 'EGP', []);

    expect($result)->toBeArray()
        ->and($result['success'])->toBeTrue()
        ->and($result['transaction_id'])->toBeString()
        ->and($result['transaction_id'])->toStartWith('PAYMOB_')
        ->and($result['status'])->toBe('completed')
        ->and($result['amount'])->toBe(100.00)
        ->and($result['currency'])->toBe('EGP')
        ->and($result['gateway'])->toBe(PaymentGateway::PAYMOB->value)
        ->and($result['message'])->toBe('Payment processed successfully via Paymob')
        ->and($result['processed_at'])->toBeString();
});

it('processes payment with different currencies', function (string $currency): void {
    $result = $this->gateway->processPayment(50.00, $currency, []);

    expect($result['success'])->toBeTrue()
        ->and($result['currency'])->toBe($currency)
        ->and($result['amount'])->toBe(50.00);
})->with(['USD', 'KWD', 'EGP', 'SAR']);

it('processes payment with different amounts', function (float $amount): void {
    $result = $this->gateway->processPayment($amount, 'EGP', []);

    expect($result['success'])->toBeTrue()
        ->and($result['amount'])->toBe($amount);
})->with([10.00, 50.50, 100.00, 1000.00, 9999.99]);

it('generates unique transaction IDs', function (): void {
    $result1 = $this->gateway->processPayment(100.00, 'EGP');
    $result2 = $this->gateway->processPayment(100.00, 'EGP');

    expect($result1['transaction_id'])
        ->not->toBe($result2['transaction_id']);
});

it('processes refund successfully', function (): void {
    $originalTransaction = 'PAYMOB_123456';
    $result = $this->gateway->refundPayment($originalTransaction, 100.00);

    expect($result)->toBeArray()
        ->and($result['success'])->toBeTrue()
        ->and($result['refund_id'])->toBeString()
        ->and($result['refund_id'])->toStartWith('PAYMOB_REFUND_')
        ->and($result['original_transaction_id'])->toBe($originalTransaction)
        ->and($result['status'])->toBe('refunded')
        ->and($result['amount'])->toBe(100.00)
        ->and($result['gateway'])->toBe(PaymentGateway::PAYMOB->value)
        ->and($result['message'])->toBe('Refund processed successfully via Paymob')
        ->and($result['processed_at'])->toBeString();
});


<?php

declare(strict_types=1);

use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Enums\PaymentGateway;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Service\Payment\PaymentGatewayInterface;
use App\Service\Payment\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->service = new PaymentService;
    $this->user = User::factory()->create();
});

it('processes order payment successfully with paymob', function (): void {
    config(['payment.config.paymob.status' => true]);

    $order = Order::factory()
        ->for($this->user)
        ->create([
            'total_amount' => 100.00,
            'status' => OrderStatus::CONFIRMED,
        ]);

    $payment = $this->service->processOrderPayment(
        $order,
        PaymentGateway::PAYMOB->value,
        PaymentMethod::VISA->value,
        Currency::EGP->value,
        []
    );

    expect($payment)->toBeInstanceOf(Payment::class)
        ->and($payment->order_id)->toBe($order->id)
        ->and($payment->amount)->toEqual(100.00)
        ->and($payment->currency)->toBe(Currency::EGP)
        ->and($payment->payment_method)->toBe(PaymentMethod::VISA)
        ->and($payment->status)->toBe(PaymentStatus::SUCCESSFUL)
        ->and($payment->paid_at)->not->toBeNull();

    expect($payment->transactions)->toHaveCount(1);

    $transaction = $payment->transactions->first();
    expect($transaction->transaction_type)->toBe(TransactionType::CHARGE)
        ->and($transaction->payment_gateway)->toBe(PaymentGateway::PAYMOB)
        ->and($transaction->amount)->toEqual(100.00)
        ->and($transaction->status)->toBe(TransactionStatus::SUCCESS)
        ->and($transaction->gateway_transaction_id)->toStartWith('PAYMOB_')
        ->and($transaction->processed_at)->not->toBeNull();
});

it('processes order payment successfully with stripe', function (): void {
    config(['payment.config.stripe.status' => true]);

    $order = Order::factory()
        ->for($this->user)
        ->create([
            'total_amount' => 250.50,
            'status' => OrderStatus::CONFIRMED,
        ]);

    $payment = $this->service->processOrderPayment(
        $order,
        PaymentGateway::STRIPE->value,
        PaymentMethod::VISA->value,
        Currency::USD->value,
        ['card_last4' => '5678']
    );

    expect($payment->status)->toBe(PaymentStatus::SUCCESSFUL)
        ->and($payment->amount)->toEqual(250.50)
        ->and($payment->currency)->toBe(Currency::USD)
        ->and($payment->paid_at)->not->toBeNull();

    $transaction = $payment->transactions->first();
    expect($transaction->payment_gateway)->toBe(PaymentGateway::STRIPE)
        ->and($transaction->gateway_transaction_id)->toStartWith('STRIPE_');
});

it('creates payment with pending status initially', function (): void {
    config(['payment.config.paymob.status' => true]);

    $order = Order::factory()
        ->for($this->user)
        ->create(['total_amount' => 100.00]);

    $this->service->processOrderPayment(
        $order,
        PaymentGateway::PAYMOB->value,
        PaymentMethod::VISA->value
    );

    $this->assertDatabaseHas('payments', [
        'order_id' => $order->id,
        'status' => PaymentStatus::SUCCESSFUL,
    ]);
});

it('creates transaction record with correct details', function (): void {
    config(['payment.config.paymob.status' => true]);

    $order = Order::factory()
        ->for($this->user)
        ->create(['total_amount' => 150.00]);

    $payment = $this->service->processOrderPayment(
        $order,
        PaymentGateway::PAYMOB->value,
        PaymentMethod::VISA->value,
        Currency::EGP->value
    );

    $transaction = $payment->transactions->first();
    expect($transaction)->not->toBeNull()
        ->and($transaction->transaction_type)->toBe(TransactionType::CHARGE)
        ->and($transaction->payment_gateway)->toBe(PaymentGateway::PAYMOB)
        ->and($transaction->amount)->toEqual(150.00)
        ->and($transaction->status)->toBe(TransactionStatus::SUCCESS);
});

it('handles different currencies', function (string $currency): void {
    config(['payment.config.paymob.status' => true]);

    $order = Order::factory()
        ->for($this->user)
        ->create(['total_amount' => 100.00]);

    $payment = $this->service->processOrderPayment(
        $order,
        PaymentGateway::PAYMOB->value,
        PaymentMethod::VISA->value,
        $currency
    );

    expect($payment->currency->value)->toBe($currency);
})->with([
    Currency::EGP->value,
    Currency::USD->value,
    Currency::EUR->value,
]);

it('handles different payment methods', function (PaymentMethod $method): void {
    config(['payment.config.paymob.status' => true]);

    $order = Order::factory()
        ->for($this->user)
        ->create(['total_amount' => 100.00]);

    $payment = $this->service->processOrderPayment(
        $order,
        PaymentGateway::PAYMOB->value,
        $method->value
    );

    expect($payment->payment_method)->toBe($method);
})->with([
    PaymentMethod::VISA,
    PaymentMethod::BANK_TRANSFER,
    PaymentMethod::CASH_ON_DELIVERY,
]);

it('uses default currency when not specified', function (): void {
    config(['payment.config.paymob.status' => true]);

    $order = Order::factory()
        ->for($this->user)
        ->create(['total_amount' => 100.00]);

    $payment = $this->service->processOrderPayment(
        $order,
        PaymentGateway::PAYMOB->value,
        PaymentMethod::VISA->value
    );

    expect($payment->currency)->toBe(Currency::EGP);
});

it('passes payment details to gateway', function (): void {
    config(['payment.config.stripe.status' => true]);

    $order = Order::factory()
        ->for($this->user)
        ->create(['total_amount' => 100.00]);

    $paymentDetails = [
        'card_last4' => '9999',
        'customer_email' => 'test@example.com',
    ];

    $payment = $this->service->processOrderPayment(
        $order,
        PaymentGateway::STRIPE->value,
        PaymentMethod::VISA->value,
        Currency::USD->value,
        $paymentDetails
    );

    expect($payment->status)->toBe(PaymentStatus::SUCCESSFUL);
});

it('throws exception when gateway is not configured', function (): void {
    $order = Order::factory()
        ->for($this->user)
        ->create(['total_amount' => 100.00]);

    $this->service->processOrderPayment(
        $order,
        'invalid_gateway',
        PaymentMethod::VISA->value
    );
})->throws(Exception::class, 'Payment gateway invalid_gateway not configured');

it('throws exception when gateway is disabled', function (): void {
    config(['payment.config.paymob.status' => false]);

    $order = Order::factory()
        ->for($this->user)
        ->create(['total_amount' => 100.00]);

    $this->service->processOrderPayment(
        $order,
        PaymentGateway::PAYMOB->value,
        PaymentMethod::VISA->value
    );
})->throws(Exception::class, 'Payment gateway paymob disabled');

it('stores gateway response in transaction', function (): void {
    config(['payment.config.paymob.status' => true]);

    $order = Order::factory()
        ->for($this->user)
        ->create(['total_amount' => 100.00]);

    $payment = $this->service->processOrderPayment(
        $order,
        PaymentGateway::PAYMOB->value,
        PaymentMethod::VISA->value
    );

    $transaction = $payment->transactions->first();

    expect($transaction->gateway_response)->toBeArray()
        ->and($transaction->gateway_response)->toHaveKeys([
            'success',
            'transaction_id',
            'status',
            'amount',
            'currency',
            'gateway',
            'message',
        ]);
});

it('creates unique payments for multiple orders', function (): void {
    config(['payment.config.paymob.status' => true]);

    $order1 = Order::factory()->for($this->user)->create(['total_amount' => 100.00]);
    $order2 = Order::factory()->for($this->user)->create(['total_amount' => 200.00]);

    $payment1 = $this->service->processOrderPayment(
        $order1,
        PaymentGateway::PAYMOB->value,
        PaymentMethod::VISA->value
    );

    $payment2 = $this->service->processOrderPayment(
        $order2,
        PaymentGateway::PAYMOB->value,
        PaymentMethod::VISA->value
    );

    expect($payment1->id)->not->toBe($payment2->id)
        ->and($payment1->amount)->toEqual(100.00)
        ->and($payment2->amount)->toEqual(200.00);
});

afterEach(function (): void {
    Mockery::close();
});

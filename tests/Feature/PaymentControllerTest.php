<?php

declare(strict_types=1);

use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Enums\PaymentGateway;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user, 'api');

    config(['payment.config.paymob.status' => true]);
    config(['payment.config.stripe.status' => true]);
});

describe('Process Payment', function (): void {
    test('user can process payment for confirmed order', function (): void {
        $order = Order::factory()
            ->for($this->user)
            ->create([
                'status' => OrderStatus::CONFIRMED,
                'total_amount' => 100.00,
            ]);

        $response = $this->postJson('/api/v1/payments', [
            'order_id' => $order->id,
            'payment_gateway' => PaymentGateway::PAYMOB->value,
            'payment_method' => PaymentMethod::VISA->value,
            'currency' => Currency::EGP->value,
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'order_id',
                    'amount',
                    'currency',
                    'payment_method',
                    'status',
                    'paid_at',
                ],
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Payment processed successfully',
            ]);

        $payment = Payment::where('order_id', $order->id)->first();
        expect($payment)->not->toBeNull()
            ->and($payment->amount)->toEqual(100.00)
            ->and($payment->status)->toBe(PaymentStatus::SUCCESSFUL);
    });

    test('user can process payment with stripe gateway', function (): void {
        $order = Order::factory()
            ->for($this->user)
            ->create([
                'status' => OrderStatus::CONFIRMED,
                'total_amount' => 250.00,
            ]);

        $response = $this->postJson('/api/v1/payments', [
            'order_id' => $order->id,
            'payment_gateway' => PaymentGateway::STRIPE->value,
            'payment_method' => PaymentMethod::VISA->value,
            'currency' => Currency::USD->value,
            'payment_details' => ['card_last4' => '1234'],
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);

        $payment = Payment::where('order_id', $order->id)->first();
        expect($payment)->not->toBeNull()
            ->and($payment->status)->toBe(PaymentStatus::SUCCESSFUL);
    });

    test('payment creates transaction record', function (): void {
        $order = Order::factory()
            ->for($this->user)
            ->create([
                'status' => OrderStatus::CONFIRMED,
                'total_amount' => 150.00,
            ]);

        $this->postJson('/api/v1/payments', [
            'order_id' => $order->id,
            'payment_gateway' => PaymentGateway::PAYMOB->value,
            'payment_method' => PaymentMethod::VISA->value,
        ]);

        $payment = Payment::where('order_id', $order->id)->first();

        expect($payment->transactions)->toHaveCount(1);
        $transaction = $payment->transactions->first();
        expect($transaction->amount)->toEqual(150.00);
    });

    test('user cannot process payment for non-confirmed order', function (): void {
        $order = Order::factory()
            ->for($this->user)
            ->create(['status' => OrderStatus::PENDING]);

        $response = $this->postJson('/api/v1/payments', [
            'order_id' => $order->id,
            'payment_gateway' => PaymentGateway::PAYMOB->value,
            'payment_method' => PaymentMethod::VISA->value,
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Canot process this payment.',
            ]);
    });

    test('user cannot process payment for another users order', function (): void {
        $anotherUser = User::factory()->create();
        $order = Order::factory()
            ->for($anotherUser)
            ->create(['status' => OrderStatus::CONFIRMED]);

        $response = $this->postJson('/api/v1/payments', [
            'order_id' => $order->id,
            'payment_gateway' => PaymentGateway::PAYMOB->value,
            'payment_method' => PaymentMethod::VISA->value,
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'This action is unauthorized.',
            ]);
    });

    test('validation fails when order_id is missing', function (): void {
        $response = $this->postJson('/api/v1/payments', [
            'payment_gateway' => PaymentGateway::PAYMOB->value,
            'payment_method' => PaymentMethod::VISA->value,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['order_id']);
    });

    test('validation fails when payment_gateway is missing', function (): void {
        $order = Order::factory()
            ->for($this->user)
            ->create(['status' => OrderStatus::CONFIRMED]);

        $response = $this->postJson('/api/v1/payments', [
            'order_id' => $order->id,
            'payment_method' => PaymentMethod::VISA->value,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['payment_gateway']);
    });

    test('validation fails when payment_method is missing', function (): void {
        $order = Order::factory()
            ->for($this->user)
            ->create(['status' => OrderStatus::CONFIRMED]);

        $response = $this->postJson('/api/v1/payments', [
            'order_id' => $order->id,
            'payment_gateway' => PaymentGateway::PAYMOB->value,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['payment_method']);
    });

    test('validation fails with invalid payment gateway', function (): void {
        $order = Order::factory()
            ->for($this->user)
            ->create(['status' => OrderStatus::CONFIRMED]);

        $response = $this->postJson('/api/v1/payments', [
            'order_id' => $order->id,
            'payment_gateway' => 'invalid_gateway',
            'payment_method' => PaymentMethod::VISA->value,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['payment_gateway']);
    });

    test('validation fails when order does not exist', function (): void {
        $response = $this->postJson('/api/v1/payments', [
            'order_id' => 99999,
            'payment_gateway' => PaymentGateway::PAYMOB->value,
            'payment_method' => PaymentMethod::VISA->value,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['order_id']);
    });

    test('uses default currency when not provided', function (): void {
        $order = Order::factory()
            ->for($this->user)
            ->create([
                'status' => OrderStatus::CONFIRMED,
                'total_amount' => 100.00,
            ]);

        $this->postJson('/api/v1/payments', [
            'order_id' => $order->id,
            'payment_gateway' => PaymentGateway::PAYMOB->value,
            'payment_method' => PaymentMethod::VISA->value,
        ]);

        $payment = Payment::where('order_id', $order->id)->first();
        expect($payment->currency)->toBe(Currency::EGP);
    });
});

describe('List Payments', function (): void {
    test('user can list their payments', function (): void {
        $order = Order::factory()->for($this->user)->create();

        Payment::factory()
            ->count(3)
            ->for($order)
            ->create();

        $response = $this->getJson('/api/v1/payments');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'order_id',
                        'amount',
                        'status',
                    ],
                ],
                'pagination',
            ]);
    });

    test('user can filter payments by order_id', function (): void {
        $order1 = Order::factory()->for($this->user)->create();
        $order2 = Order::factory()->for($this->user)->create();

        Payment::factory()->for($order1)->create();
        Payment::factory()->for($order2)->count(2)->create();

        $response = $this->getJson("/api/v1/payments?order_id={$order1->id}");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    });

    test('user cannot see other users payments', function (): void {
        $anotherUser = User::factory()->create();
        $order = Order::factory()->for($anotherUser)->create();

        Payment::factory()->for($order)->count(3)->create();

        $response = $this->getJson('/api/v1/payments');

        $response->assertStatus(200)
            ->assertJsonCount(0, 'data');
    });

});

describe('Show Payment', function (): void {
    test('user can view their payment details', function (): void {
        $order = Order::factory()->for($this->user)->create();
        $payment = Payment::factory()->for($order)->create();

        $response = $this->getJson("/api/v1/payments/{$payment->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'order_id',
                    'amount',
                    'currency',
                    'status',
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $payment->id,
                    'order_id' => $order->id,
                ],
            ]);
    });

    test('user cannot view another users payment', function (): void {
        $anotherUser = User::factory()->create();
        $order = Order::factory()->for($anotherUser)->create();
        $payment = Payment::factory()->for($order)->create();

        $response = $this->getJson("/api/v1/payments/{$payment->id}");

        $response->assertStatus(404);
    });

    test('returns 404 for non-existent payment', function (): void {
        $response = $this->getJson('/api/v1/payments/12334');

        $response->assertStatus(404);
    });
});

describe('Get Order Payments', function (): void {
    test('user can get all payments for their order', function (): void {
        $order = Order::factory()->for($this->user)->create();
        Payment::factory()->count(3)->for($order)->create();

        $response = $this->getJson("/api/v1/payments/order/{$order->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'order_id',
                        'amount',
                        'status',
                    ],
                ],
            ])
            ->assertJsonCount(3, 'data');
    });

    test('user cannot get payments for another users order', function (): void {
        $anotherUser = User::factory()->create();
        $order = Order::factory()->for($anotherUser)->create();
        Payment::factory()->count(2)->for($order)->create();

        $response = $this->getJson("/api/v1/payments/order/{$order->id}");

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'This action is unauthorized.',
            ]);
    });

    test('payments include transaction details', function (): void {
        $order = Order::factory()->for($this->user)->create();
        $payment = Payment::factory()->for($order)->create();

        $response = $this->getJson("/api/v1/payments/order/{$order->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'transactions',
                    ],
                ],
            ]);
    });

    test('returns 404 for non-existent order', function (): void {
        $response = $this->getJson('/api/v1/payments/order/99999');

        $response->assertStatus(404);
    });
});

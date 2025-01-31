<?php

namespace Database\Factories;

use App\Enums\PaymentGateway;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PaymentTransaction>
 */
class PaymentTransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $status = fake()->randomElement(TransactionStatus::cases());
        $transactionType = fake()->randomElement(TransactionType::cases());

        return [
            'payment_id' => Payment::factory(),
            'transaction_type' => $transactionType,
            'payment_gateway' => fake()->randomElement(PaymentGateway::cases()),
            'amount' => fake()->randomFloat(2, 10, 1000),
            'gateway_transaction_id' => fake()->optional()->uuid(),
            'status' => $status,
            'gateway_status' => $status === TransactionStatus::SUCCESS ? 'succeeded' : ($status === TransactionStatus::FAILED ? 'declined' : 'processing'),
            'gateway_response' => $status === TransactionStatus::FAILED ? json_encode(['error' => 'Card declined', 'code' => 'card_declined']) : null,
            'failure_reason' => $status === TransactionStatus::FAILED ? fake()->randomElement(['insufficient_funds', 'card_declined', 'network_error']) : null,
            'processed_at' => $status !== TransactionStatus::PENDING ? fake()->dateTimeBetween('-30 days', 'now') : null,
        ];
    }
}

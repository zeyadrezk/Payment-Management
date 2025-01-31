<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $status = fake()->randomElement(PaymentStatus::cases());
        $amount = fake()->randomFloat(2, 10, 1000);

        return [
            'order_id' => Order::factory(),
            'amount' => $amount,
            'currency' => fake()->randomElement(Currency::cases()),
            'payment_method' => fake()->randomElement(PaymentMethod::cases()),
            'status' => $status,
            'amount_refunded' => $status === PaymentStatus::REFUNDED ? $amount * fake()->randomFloat(2, 0.1, 1) : 0,
            'paid_at' => in_array($status, [PaymentStatus::SUCCESSFUL, PaymentStatus::REFUNDED]) ? fake()->dateTimeBetween('-30 days', 'now') : null,
            'failure_reason' => $status === PaymentStatus::FAILED ? fake()->randomElement(['insufficient_funds', 'card_declined', 'network_error']) : null,
        ];
    }
}

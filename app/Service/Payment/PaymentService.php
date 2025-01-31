<?php

declare(strict_types=1);

namespace App\Service\Payment;

use App\Enums\Currency;
use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Order;
use App\Models\Payment;
use Exception;

class PaymentService
{
    public function processOrderPayment(
        Order $order,
        string $gatewayName,
        string $paymentMethod,
        string $currency = Currency::EGP->value,
        array $paymentDetails = []
    ): Payment {
        $payment = Payment::create([
            'order_id' => $order->id,
            'amount' => $order->total_amount,
            'currency' => $currency,
            'payment_method' => $paymentMethod,
            'status' => PaymentStatus::PENDING,
        ]);

        try {
            $gateway = $this->getGateway($gatewayName);

            $result = $gateway->processPayment(
                $order->total_amount,
                $currency,
                $paymentDetails
            );

            $transactionStatus = $result['success']
                ? TransactionStatus::SUCCESS
                : TransactionStatus::FAILED;

            $payment->transactions()->create([
                'transaction_type' => TransactionType::CHARGE,
                'payment_gateway' => PaymentGateway::from($gatewayName),
                'amount' => $order->total_amount,
                'gateway_transaction_id' => $result['transaction_id'],
                'status' => $transactionStatus,
                'gateway_status' => $result['status'],
                'gateway_response' => $result,
                'failure_reason' => $result['success'] ? null : $result['message'],
                'processed_at' => now(),
            ]);

            $payment->update([
                'status' => $result['success'] ? PaymentStatus::SUCCESSFUL : PaymentStatus::FAILED,
                'paid_at' => $result['success'] ? now() : null,
                'failure_reason' => $result['success'] ? null : $result['message'],
            ]);

            return $payment;
        } catch (Exception $e) {
            $payment->update([
                'status' => PaymentStatus::FAILED,
                'failure_reason' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    private function getGateway(string $gatewayName): PaymentGatewayInterface
    {
        $gateways = config('payment.gateways', []);
        $config = config('payment.config', []);

        $gatewayClass = $gateways[$gatewayName] ?? null;

        if (! $gatewayClass || ! class_exists($gatewayClass)) {
            throw new Exception("Payment gateway {$gatewayName} not configured");
        }

        if (! $config[$gatewayName]['status']) {
            throw new Exception("Payment gateway {$gatewayName} disabled");
        }

        return app($gatewayClass);
    }
}

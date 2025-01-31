<?php

use App\Enums\PaymentGateway;
use App\Service\Payment\PaymobGateway;
use App\Service\Payment\StripeGateway;

return [
    'gateways' => [
        PaymentGateway::PAYMOB->value => PaymobGateway::class,
        PaymentGateway::STRIPE->value => StripeGateway::class,
    ],

    'config' => [
        PaymentGateway::PAYMOB->value => [
            'api_key' => env('PAYMOB_API_KEY'),
            'secret_key' => env('PAYMOB_SECRET_KEY'),
            'api_version' => env('PAYMOB_API_VERSION'),
            'status' => env('PAYMOB_STATUS', true),
        ],

        PaymentGateway::STRIPE->value => [
            'api_key' => env('STRIPE_API_KEY'),
            'secret_key' => env('STRIPE_SECRET_KEY'),
            'api_version' => env('STRIPE_API_VERSION'),
            'status' => env('STRIPE_STATUS', false),

        ],

    ],

];

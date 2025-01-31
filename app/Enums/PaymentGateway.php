<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentGateway: string
{
    case STRIPE = 'stripe';
    case PAYPAL = 'paypal';
    case PAYMOB = 'paymob';
}

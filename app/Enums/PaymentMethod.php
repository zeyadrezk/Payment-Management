<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case VISA = 'visa';
    case BANK_TRANSFER = 'bank_transfer';
    case CASH_ON_DELIVERY = 'cash_on_delivery';
}

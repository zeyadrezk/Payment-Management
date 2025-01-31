<?php

declare(strict_types=1);

namespace App\Enums;

enum TransactionType: string
{
    case AUTHORIZE = 'authorize';
    case CAPTURE = 'capture';
    case CHARGE = 'charge';
    case REFUND = 'refund';
}

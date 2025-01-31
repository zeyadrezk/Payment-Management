<?php

declare(strict_types=1);

namespace App\Enums;

enum Currency: string
{
    case EGP = 'EGP';
    case USD = 'USD';
    case EUR = 'EUR';
    case GBP = 'GBP';
    case KWD = 'KWD';
    case SAR = 'SAR';
    case AED = 'AED';
}

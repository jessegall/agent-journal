<?php

declare(strict_types=1);

namespace App\Bus\Routines;

enum AttemptStatus: string
{
    case Ready = 'ready';
    case Claimed = 'claimed';
    case Settled = 'settled';
    case Revoked = 'revoked';
}

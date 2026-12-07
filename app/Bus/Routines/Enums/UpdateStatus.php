<?php

declare(strict_types=1);

namespace App\Bus\Routines\Enums;

enum UpdateStatus: string
{
    case Accepted = 'accepted';
    case Delivering = 'delivering';
    case Settled = 'settled';
}

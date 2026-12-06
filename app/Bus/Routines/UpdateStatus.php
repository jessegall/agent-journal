<?php

declare(strict_types=1);

namespace App\Bus\Routines;

enum UpdateStatus: string
{
    case Accepted = 'accepted';
    case Delivering = 'delivering';
    case Settled = 'settled';
}

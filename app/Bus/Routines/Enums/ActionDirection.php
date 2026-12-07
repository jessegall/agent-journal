<?php

declare(strict_types=1);

namespace App\Bus\Routines\Enums;

enum ActionDirection: string
{
    case Forward = 'forward';
    case Undo = 'undo';
}

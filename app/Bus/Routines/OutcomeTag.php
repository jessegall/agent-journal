<?php

declare(strict_types=1);

namespace App\Bus\Routines;

enum OutcomeTag: string
{
    case Returned = 'return';
    case Thrown = 'throw';
}

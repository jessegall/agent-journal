<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

/**
 * Why the turn of an agent in a terminal was cut off.
 */
enum CutOffCause: string
{
    case SignInRefused = 'sign-in-refused';
    case ProgramEnded = 'program-ended';
}

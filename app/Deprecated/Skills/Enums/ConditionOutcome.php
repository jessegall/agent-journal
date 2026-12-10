<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Enums;

/**
 * The three answers of a skill condition. Only Match makes a skill eligible; Unavailable never turns into a match.
 *
 * @deprecated
 */
enum ConditionOutcome: string
{
    case Match = 'match';
    case NoMatch = 'no_match';
    case Unavailable = 'unavailable';
}

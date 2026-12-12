<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Enums;

/**
 * How far a shell line could be read.
 */
enum LineOutcome: string
{
    case Complete = 'complete';
    case Unsupported = 'unsupported';
    case Invalid = 'invalid';
    case LimitExceeded = 'limit_exceeded';
}

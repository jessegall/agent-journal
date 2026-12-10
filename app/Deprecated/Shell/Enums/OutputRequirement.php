<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Enums;

/**
 * How much of a segment's output the journal must keep and read: tests, checks and builds need it whole.
 *
 * @deprecated
 */
enum OutputRequirement: string
{
    case Full = 'full';
    case Ordinary = 'ordinary';
}

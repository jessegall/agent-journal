<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

/**
 * Where the number of the memory of a process comes from.
 */
enum MemorySource
{
    case Measured;

    case MeasuredInPart;

    case EarlierRuns;

    case Agent;

    case Estimate;
}

<?php

declare(strict_types=1);

namespace Domain\Memory\Enums;

/**
 * The weights a memory may have: forgotten removes it at the next compaction, lightest is the least it keeps, and
 * heaviest the most it weighs.
 *
 * @deprecated
 */
enum MemoryWeightLimit: int
{
    case Forgotten = 0;
    case Lightest = 1;
    case Heaviest = 10;
}

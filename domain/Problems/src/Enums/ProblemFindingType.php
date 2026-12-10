<?php

declare(strict_types=1);

namespace Domain\Problems\Enums;

/**
 * What one check of a subject found: the problem is there, it is gone, or the evidence cannot say.
 *
 * @deprecated
 */
enum ProblemFindingType
{
    case Present;
    case Absent;
    case Unavailable;
}

<?php

declare(strict_types=1);

namespace Domain\Problems\Exceptions;

use Domain\Problems\Enums\ProblemFindingType;
use LogicException;

/**
 * A check read for a case it is not: an observation of a check that found nothing, or a clearing of one that did.
 *
 * @deprecated
 */
final class ProblemFindingMisread extends LogicException
{
    public static function asCase(ProblemFindingType $requested, ProblemFindingType $actual): self
    {
        return new self("A {$actual->name} problem check was read as {$requested->name}.");
    }
}

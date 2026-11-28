<?php

declare(strict_types=1);

namespace App\Problems\Values;

use App\Problems\Enums\ProblemRowActionType;

/**
 * One owner action on the version of a problem they saw.
 */
final readonly class ProblemRowAction
{
    public function __construct(
        public ProblemRowActionType $action,
        public ProblemVersion $version,
    ) {}
}

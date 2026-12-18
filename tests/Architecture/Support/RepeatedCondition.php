<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * A scope that writes out the whole condition of another scope of its model; a copy tests exactly what the other does.
 */
final readonly class RepeatedCondition
{
    public function __construct(
        public ScopeConditionList $scope,
        public ScopeConditionList $repeated,
        public bool $isCopy,
    ) {}
}

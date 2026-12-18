<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * A scope that writes out the whole condition of another scope of its model; a copy tests exactly what the other does.
 */
final readonly class RepeatedCheck
{
    public function __construct(
        public ScopeConditions $scope,
        public ScopeConditions $repeated,
        public bool $isCopy,
    ) {}
}

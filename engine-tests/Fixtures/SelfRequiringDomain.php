<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

/**
 * A test domain that requires itself.
 */
final readonly class SelfRequiringDomain extends CircleTestDomain
{
    /**
     * Requires itself.
     */
    public function requires(): array
    {
        return [SelfRequiringDomain::class];
    }
}

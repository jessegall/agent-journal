<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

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

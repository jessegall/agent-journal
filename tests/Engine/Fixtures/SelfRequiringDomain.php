<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use Override;

/**
 * A test domain that requires itself.
 */
final readonly class SelfRequiringDomain extends CircleTestDomain
{
    /**
     * Requires itself.
     */
    #[Override]
    public function requires(): array
    {
        return [SelfRequiringDomain::class];
    }
}

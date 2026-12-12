<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use Override;

/**
 * A test domain that requires the first domain, which closes the circle.
 */
final readonly class CircleThirdDomain extends CircleTestDomain
{
    /**
     * Requires the first domain, which closes the circle.
     */
    #[Override]
    public function requires(): array
    {
        return [CircleFirstDomain::class];
    }
}

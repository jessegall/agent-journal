<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use Override;

/**
 * A test domain that requires the second domain of the circle.
 */
final readonly class CircleFirstDomain extends CircleTestDomain
{
    /**
     * Requires the second domain of the circle.
     */
    #[Override]
    public function requires(): array
    {
        return [CircleSecondDomain::class];
    }
}

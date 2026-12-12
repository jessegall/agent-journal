<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use Override;

/**
 * A test domain that requires the third domain of the circle.
 */
final readonly class CircleSecondDomain extends CircleTestDomain
{
    /**
     * Requires the third domain of the circle.
     */
    #[Override]
    public function requires(): array
    {
        return [CircleThirdDomain::class];
    }
}

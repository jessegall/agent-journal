<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\DependencyDeclaration;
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
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                CircleSecondDomain::class,
            ],
        );
    }
}

<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\DependencyDeclaration;
use Override;

/**
 * A domain that has something extra for the second domain of an optional circle.
 */
final readonly class OptionalCircleFirstDomain extends CircleTestDomain
{
    /**
     * Names the second domain as optional.
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            optional: [
                OptionalCircleSecondDomain::class,
            ],
        );
    }
}

<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\DependencyDeclaration;
use Override;

/**
 * A domain that requires the first domain of an optional circle, which closes it.
 */
final readonly class OptionalCircleSecondDomain extends CircleTestDomain
{
    /**
     * Requires the first domain.
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                OptionalCircleFirstDomain::class,
            ],
        );
    }
}

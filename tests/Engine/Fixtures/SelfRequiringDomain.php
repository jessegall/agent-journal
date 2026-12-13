<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\DependencyDeclaration;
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
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                SelfRequiringDomain::class,
            ],
        );
    }
}

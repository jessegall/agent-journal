<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\DependencyDeclaration;
use Override;

/**
 * A test domain that names itself as optional.
 */
final readonly class SelfOptionalDomain extends CircleTestDomain
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            optional: [
                SelfOptionalDomain::class,
            ],
        );
    }
}

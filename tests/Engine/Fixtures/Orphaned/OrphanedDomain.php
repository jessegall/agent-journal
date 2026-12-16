<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures\Orphaned;

use App\Engine\Domains\DependencyDeclaration;
use Override;
use Tests\Engine\Fixtures\CircleTestDomain;

/**
 * A test domain with something extra for a domain whose code is deleted.
 */
final readonly class OrphanedDomain extends CircleTestDomain
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            optional: [
                'Tests\\Engine\\Fixtures\\Deleted\\DeletedDomain',
            ],
        );
    }
}

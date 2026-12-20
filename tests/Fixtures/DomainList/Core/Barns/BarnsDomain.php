<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainList\Core\Barns;

use App\Engine\Domains\DependencyDeclaration;

/**
 * A core domain.
 */
final class BarnsDomain
{
    /**
     * The domains it stands on.
     */
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}

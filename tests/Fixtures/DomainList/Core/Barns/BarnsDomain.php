<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainList\Core\Barns;

use App\Engine\Domains\DependencyDeclaration;

/**
 * A core domain without the CoreDomain marker.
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

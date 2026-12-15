<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainList;

use App\Engine\Domains\Contracts\CoreDomain;
use App\Engine\Domains\DependencyDeclaration;

final class ZebrasDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}

final class GiraffesDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}

/**
 * A domain outside domain/Core that marks itself as a core domain.
 */
final class FencesDomain implements CoreDomain
{
    /**
     * The domains it stands on.
     */
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}

<?php

declare(strict_types=1);

namespace Tests\Fixtures\CoreDomainWords\Giraffes;

use App\Engine\Domains\DependencyDeclaration;

/**
 * A root domain: it requires nothing.
 */
final class GiraffesDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}

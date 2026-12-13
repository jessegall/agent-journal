<?php

declare(strict_types=1);

namespace Tests\Fixtures\CoreDomainWords\Zebras;

use App\Engine\Domains\DependencyDeclaration;

/**
 * A domain built on the Giraffes domain.
 */
final class ZebrasDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [GiraffesDomain::class],
        );
    }
}

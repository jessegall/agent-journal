<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainCycles\Domain\Ferries;

use App\Engine\Domains\DependencyDeclaration;
use Tests\Fixtures\DomainCycles\Domain\Harbours\HarboursDomain;

final class FerriesDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                HarboursDomain::class,
            ],
        );
    }
}

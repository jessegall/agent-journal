<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainCycles\Domain\Harbours;

use App\Engine\Domains\DependencyDeclaration;
use Tests\Fixtures\DomainCycles\Domain\Ferries\FerriesDomain;
use Tests\Fixtures\DomainCycles\Domain\Tides\TidesDomain;

final class HarboursDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                TidesDomain::class,
            ],
            optional: [
                FerriesDomain::class,
            ],
        );
    }
}

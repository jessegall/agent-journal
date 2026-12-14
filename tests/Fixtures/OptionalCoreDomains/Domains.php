<?php

declare(strict_types=1);

namespace Tests\Fixtures\OptionalCoreDomains\Domain\Lanterns;

use App\Engine\Domains\DependencyDeclaration;
use Tests\Fixtures\OptionalCoreDomains\Domain\Core\Wicks\WicksDomain;
use Tests\Fixtures\OptionalCoreDomains\Domain\Oils\OilsDomain;

final class LanternsDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            optional: [
                WicksDomain::class,
                OilsDomain::class,
            ],
        );
    }
}

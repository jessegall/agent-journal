<?php

declare(strict_types=1);

namespace Tests\Fixtures\ExtensionCycles\Cargo\Ships;

use App\Engine\Domains\DependencyDeclaration;
use Tests\Fixtures\ExtensionCycles\Cargo\Ports\PortsDomain;

final class ShipsDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                PortsDomain::class,
            ],
        );
    }
}

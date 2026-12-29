<?php

declare(strict_types=1);

namespace Tests\Fixtures\ExtensionCycles\Cargo\Ports;

use App\Engine\Domains\DependencyDeclaration;
use Tests\Fixtures\ExtensionCycles\Cargo\Ships\ShipsDomain;

final class PortsDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                ShipsDomain::class,
            ],
        );
    }
}

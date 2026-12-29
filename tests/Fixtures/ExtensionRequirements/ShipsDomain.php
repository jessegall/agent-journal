<?php

declare(strict_types=1);

namespace Tests\Fixtures\ExtensionRequirements\Cargo\Ships;

use App\Engine\Domains\DependencyDeclaration;

final class ShipsDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}

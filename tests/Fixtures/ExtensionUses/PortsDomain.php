<?php

declare(strict_types=1);

namespace Tests\Fixtures\ExtensionUses\Cargo\Ports;

use App\Engine\Domains\DependencyDeclaration;

final class PortsDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}

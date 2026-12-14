<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainCycles\Domain\Tides;

use App\Engine\Domains\DependencyDeclaration;

final class TidesDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}

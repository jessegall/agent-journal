<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainList;

use App\Engine\Domains\DependencyDeclaration;

final class ZebrasDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}

final class GiraffesDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}

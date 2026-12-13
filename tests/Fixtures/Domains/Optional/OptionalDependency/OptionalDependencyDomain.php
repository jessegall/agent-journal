<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Optional\OptionalDependency;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;

final class OptionalDependencyDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain another one uses when it is there.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}

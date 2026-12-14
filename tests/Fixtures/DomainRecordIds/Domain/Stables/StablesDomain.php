<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainRecordIds\Domain\Stables;

use App\Engine\Domains\DependencyDeclaration;

final class StablesDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}

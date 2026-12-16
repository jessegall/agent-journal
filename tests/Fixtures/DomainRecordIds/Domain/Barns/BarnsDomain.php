<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainRecordIds\Domain\Barns;

use App\Engine\Domains\DependencyDeclaration;

final class BarnsDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}

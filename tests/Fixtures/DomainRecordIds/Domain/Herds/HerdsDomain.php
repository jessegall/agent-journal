<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainRecordIds\Domain\Herds;

use App\Engine\Domains\DependencyDeclaration;

final class HerdsDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}

<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainRecordIds\Domain\Paddocks;

use App\Engine\Domains\DependencyDeclaration;

final class PaddocksDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}

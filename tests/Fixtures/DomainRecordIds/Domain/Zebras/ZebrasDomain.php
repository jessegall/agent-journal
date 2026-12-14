<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainRecordIds\Domain\Zebras;

use App\Engine\Domains\DependencyDeclaration;
use Tests\Fixtures\DomainRecordIds\Domain\Herds\HerdsDomain;

final class ZebrasDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [HerdsDomain::class],
        );
    }
}

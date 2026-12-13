<?php

declare(strict_types=1);

namespace Tests\Fixtures\CoreDomainRequirements\Core\Stables;

use App\Engine\Domains\DependencyDeclaration;
use Tests\Fixtures\CoreDomainRequirements\Core\Fields\FieldsDomain;
use Tests\Fixtures\CoreDomainRequirements\Zebras\ZebrasDomain;

final class StablesDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                ZebrasDomain::class,
                FieldsDomain::class,
            ],
        );
    }
}

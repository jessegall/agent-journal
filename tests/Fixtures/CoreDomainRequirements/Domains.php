<?php

declare(strict_types=1);

namespace Tests\Fixtures\CoreDomainRequirements\Core\Stables;

use Tests\Fixtures\CoreDomainRequirements\Core\Fields\FieldsDomain;
use Tests\Fixtures\CoreDomainRequirements\Zebras\ZebrasDomain;

final class StablesDomain
{
    public function requires(): array
    {
        return [
            ZebrasDomain::class,
            FieldsDomain::class,
        ];
    }
}

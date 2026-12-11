<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainRequirements\Domain\Zebras;

use Tests\Fixtures\DomainRequirements\Domain\Fields\FieldsStore;
use Tests\Fixtures\DomainRequirements\Domain\Herds\HerdsDomain;
use Tests\Fixtures\DomainRequirements\Domain\Stables\StablesStore;

final class ZebrasDomain
{
    public function requires(): array
    {
        return [HerdsDomain::class];
    }
}

final class ZebraPage
{
    public function __construct(
        private FieldsStore $fields,
        private StablesStore $stables,
    ) {}
}

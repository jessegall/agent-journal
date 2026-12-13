<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainRequirements\Domain\Zebras;

use App\Engine\Domains\DependencyDeclaration;
use Tests\Fixtures\DomainRequirements\Domain\Fields\FieldsStore;
use Tests\Fixtures\DomainRequirements\Domain\Herds\HerdsDomain;
use Tests\Fixtures\DomainRequirements\Domain\Stables\StablesStore;

final class ZebrasDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [HerdsDomain::class],
        );
    }
}

final class ZebraPage
{
    public function __construct(
        private FieldsStore $fields,
        private StablesStore $stables,
    ) {}
}

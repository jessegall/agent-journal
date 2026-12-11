<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainRequirements\Domain\Herds;

use Tests\Fixtures\DomainRequirements\Domain\Fields\FieldsDomain;

final class HerdsDomain
{
    public function requires(): array
    {
        return [FieldsDomain::class];
    }
}

<?php

declare(strict_types=1);

namespace Tests\Fixtures\DomainRequirements\Domain\Herds;

use App\Engine\Domains\DependencyDeclaration;
use Tests\Fixtures\DomainRequirements\Domain\Fields\FieldsDomain;

final class HerdsDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [FieldsDomain::class],
        );
    }
}

<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignSubjects\Domain\Stables;

use App\Engine\Domains\DependencyDeclaration;
use Tests\Fixtures\ForeignSubjects\Domain\Zebras\ZebrasDomain;

final class StablesDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(required: [ZebrasDomain::class]);
    }
}

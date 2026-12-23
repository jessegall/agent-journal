<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignSubjects\Domain\Zebras;

use App\Engine\Domains\DependencyDeclaration;
use Tests\Fixtures\ForeignSubjects\Domain\Stables\StablesDomain;

final class ZebrasDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(optional: [StablesDomain::class]);
    }
}

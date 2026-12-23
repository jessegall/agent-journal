<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignRelations\Domain\Plans;

use App\Engine\Domains\DependencyDeclaration;
use Domain\Tasks\TasksDomain;

final class PlansDomain
{
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(required: [TasksDomain::class]);
    }
}

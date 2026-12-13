<?php

declare(strict_types=1);

namespace Tests\Fixtures\Boundary\Tables\Plans;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Boundary\Tables\Tasks\TasksDomain;

final class PlansDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain for the table rules that requires Tasks.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [TasksDomain::class],
        );
    }
}

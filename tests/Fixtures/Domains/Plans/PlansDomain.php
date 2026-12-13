<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Plans;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Domains\Tasks\TasksDomain;

final class PlansDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that requires Tasks.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [TasksDomain::class],
        );
    }
}

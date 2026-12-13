<?php

declare(strict_types=1);

namespace Tests\Fixtures\Boundary\EventCalls\Plans;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Boundary\EventCalls\Tasks\TasksDomain;

final class PlansDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that listens to Tasks events.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [TasksDomain::class],
        );
    }
}

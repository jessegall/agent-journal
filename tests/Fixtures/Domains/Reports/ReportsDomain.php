<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Reports;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Domains\Plans\PlansDomain;
use Tests\Fixtures\Domains\Tasks\TasksDomain;

final class ReportsDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that requires Tasks and Plans, which also requires Tasks.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [TasksDomain::class, PlansDomain::class],
        );
    }
}

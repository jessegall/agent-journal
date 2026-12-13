<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\DoubleRequiring;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Domains\Tasks\TasksDomain;

final class DoubleRequiringDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that requires Tasks twice.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [TasksDomain::class, TasksDomain::class],
        );
    }
}

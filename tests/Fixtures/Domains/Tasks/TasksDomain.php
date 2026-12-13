<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Tasks;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;

final class TasksDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that requires nothing.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}

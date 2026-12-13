<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Migration;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;

final class MigrationDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain with a migration of its own.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}

<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\ListenerMigration;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;
use Domain\Comments\CommentsDomain;

final class ListenerMigrationDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain with a migration and a listener.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [CommentsDomain::class],
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Support\Eloquent\Project;

/**
 * For a model whose rows belong to one project or to Global: a query sees the selection's rows and the Global ones.
 */
trait ProjectOrGlobalMembership
{
    use ProjectMembership;

    protected static function showsGlobalRecords(): bool
    {
        return true;
    }
}

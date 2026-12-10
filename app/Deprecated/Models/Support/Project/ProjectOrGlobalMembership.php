<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Project;

use App\Deprecated\Models\Support\Project\ProjectMembership;
/**
 * For a model whose rows belong to one project or to Global: a query sees the selection's rows and the Global ones.
 *
 * @deprecated
 */
trait ProjectOrGlobalMembership
{
    use ProjectMembership;

    protected static function showsGlobalRecords(): bool
    {
        return true;
    }
}

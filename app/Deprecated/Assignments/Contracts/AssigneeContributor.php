<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Contracts;

use App\Deprecated\Assignments\AssigneeDefinition;

/**
 * A domain whose actors or places can hold assigned records, such as Access for users.
 *
 * @deprecated
 */
interface AssigneeContributor
{
    /**
     * @return list<AssigneeDefinition>
     */
    public function assignees(): array;
}

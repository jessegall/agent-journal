<?php

declare(strict_types=1);

namespace App\Assignments\Contracts;

use App\Assignments\AssigneeDefinition;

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

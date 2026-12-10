<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Contracts;

use App\Deprecated\Support\Assign\AssigneeIdentity;

/**
 * Something that can hold assigned work, an actor or a desk alike, named by its assignee identity.
 *
 * @deprecated
 */
interface Assignee
{
    /**
     * The identity assignments to this assignee are kept under.
     */
    public function assigneeIdentity(): AssigneeIdentity;
}

<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Contracts;

use App\Deprecated\Support\Assign\AssigneeIdentity;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * Fresh subqueries of assigned record ids, for a domain query to filter by with whereIn or whereNotIn.
 *
 * @deprecated
 */
interface AssignedIdSource
{
    /**
     * The ids of the records of the type the holder holds.
     */
    public function heldIds(string $type, AssigneeIdentity $holder): Builder;

    /**
     * The ids of the records of the type anyone holds.
     */
    public function assignedIds(string $type): Builder;
}

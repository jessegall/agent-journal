<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Contracts;

use App\Deprecated\Assignments\Exceptions\AssigneeUnavailable;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Records\Contracts\AssignmentDestination;

/**
 * Resolves the destinations of one registered type of assignee.
 *
 * @deprecated
 */
interface DestinationProvider
{
    /**
     * @throws AssigneeUnavailable
     */
    public function destinationsFor(AssigneeIdentity $requested): AssignmentDestination;
}

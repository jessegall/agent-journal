<?php

declare(strict_types=1);

namespace App\Assignments\Queries;

use App\Assignments\Contracts\AssignedWorkQuery as AssignedWorkResolverContract;
use App\Assignments\Contracts\AssignmentProviders;
use App\Support\Assign\AssigneeIdentity;

/**
 * Counts an actor's unfinished records of a type through the work provider its owner registered. A provider's failure
 * reaches the caller as it was thrown; nothing stands in for a count it could not give.
 */
final readonly class AssignedWorkQuery implements AssignedWorkResolverContract
{
    public function __construct(private AssignmentProviders $providers) {}

    public function count(string $type, AssigneeIdentity $holder): int
    {
        return $this->providers->assignedWork($type)->countFor($holder);
    }
}

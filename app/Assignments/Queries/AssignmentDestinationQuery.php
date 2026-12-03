<?php

declare(strict_types=1);

namespace App\Assignments\Queries;

use App\Assignments\Contracts\Assignee;
use App\Assignments\Contracts\AssignmentDestinationQuery as AssignmentDestinationResolverContract;
use App\Assignments\DestinationRegistry;
use App\Support\Assign\AssigneeIdentity;

/**
 * The assignee side of a recipient's destinations.
 */
final readonly class AssignmentDestinationQuery implements AssignmentDestinationResolverContract
{
    public function __construct(private DestinationRegistry $destinations) {}

    public function resolve(AssigneeIdentity $requested): Assignee
    {
        return $this->destinations->destinationsFor($requested)->assignee();
    }
}

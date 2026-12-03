<?php

declare(strict_types=1);

namespace App\Assignments;

use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Assignments\Contracts\AutoAssignmentAccess;
use App\Assignments\Exceptions\AutoAssignmentRefused;

/**
 * The policy while nothing else is bound: nobody may read or change an auto-assignment.
 */
final readonly class DenyAllAutoAssignmentAccess implements AutoAssignmentAccess
{
    public function assertCanRead(Actor $actor, ActorReference $target): void
    {
        throw AutoAssignmentRefused::forRead($actor);
    }

    public function assertCanWrite(Actor $actor, ActorReference $target): void
    {
        throw AutoAssignmentRefused::forWrite($actor);
    }

    public function canReadTotals(Actor $actor, ActorReference $target): bool
    {
        return false;
    }
}

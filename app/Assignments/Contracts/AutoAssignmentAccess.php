<?php

declare(strict_types=1);

namespace App\Assignments\Contracts;

use App\Actors\Contracts\Actor;
use App\Assignments\Exceptions\AssignmentRefused;
use App\Assignments\Exceptions\AutoAssignmentRefused;
use App\Support\ActorReference;

/**
 * Who may read and who may change an actor's auto-assignments. Selection code never receives it.
 */
interface AutoAssignmentAccess
{
    /**
     * @throws AutoAssignmentRefused
     * @throws AssignmentRefused
     */
    public function assertCanRead(Actor $actor, ActorReference $target): void;

    /**
     * @throws AutoAssignmentRefused
     * @throws AssignmentRefused
     */
    public function assertCanWrite(Actor $actor, ActorReference $target): void;

    /**
     * Whether the reader may see the target's held count and room, asked once requireRead has passed: an actor
     * reading its own auto-assignment sees only its safe status.
     */
    public function canReadTotals(Actor $actor, ActorReference $target): bool;
}

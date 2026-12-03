<?php

declare(strict_types=1);

namespace App\Assignments\Contracts;

use App\Actors\ActorReference;
use App\Assignments\AutoAssignmentView;
use App\Assignments\CursorPage;
use App\Assignments\Exceptions\AssignmentRefused;
use App\Assignments\Exceptions\AutoAssignmentRefused;
use App\Support\AutoAssignmentFact;
use App\Support\AutoAssignmentKey;
use App\Support\IdListPaging;
use PhpOption\Option;

/**
 * Reads the stored auto-assignments; a read never creates one.
 */
interface AutoAssignmentRepository
{
    /**
     * The actor's auto-assignment of the type; none when it was never enabled.
     *
     * @return Option<AutoAssignmentFact>
     */
    public function forActor(AutoAssignmentKey $key): Option;

    /**
     * Where the actor's auto-assignment of the type stands now, for a reader allowed to read it; totals only when the
     * reader may see them.
     *
     * @throws AutoAssignmentRefused
     * @throws AssignmentRefused
     */
    public function status(AutoAssignmentKey $key): AutoAssignmentView;

    /**
     * One page of the auto-assignments that are on, by id, for the engine's maintenance only.
     *
     * @return CursorPage<AutoAssignmentFact>
     */
    public function enabled(IdListPaging $page): CursorPage;

    /**
     * One page of the actor's auto-assignments, on or off, by id.
     *
     * @return CursorPage<AutoAssignmentFact>
     */
    public function listFor(ActorReference $actor, IdListPaging $page): CursorPage;
}

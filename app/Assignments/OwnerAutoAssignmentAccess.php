<?php

declare(strict_types=1);

namespace App\Assignments;

use App\Access\Contracts\AgentAuthority;
use App\Access\Contracts\JournalAdmission;
use App\Access\Contracts\TargetAuthorizer;
use App\Access\Exceptions\ActorNotAllowed;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Actors\Exceptions\ActorUnavailable;
use App\Assignments\Contracts\AutoAssignmentAccess;
use App\Assignments\Exceptions\AssignmentRefused;
use App\Assignments\Exceptions\AutoAssignmentRefused;
use App\Assignments\Policies\AssignmentPolicy;
use App\Records\Models\AssignmentRecord;

/**
 * The owner reads and changes anyone's auto-assignments; a dispatching agent those of another agent, never its own or a
 * user's; any other agent only reads its own. An actor with no stored authority, such as the engine, does neither.
 */
final readonly class OwnerAutoAssignmentAccess implements AutoAssignmentAccess
{
    public function __construct(
        private JournalAdmission $admission,
        private AgentAuthority $agents,
        private TargetAuthorizer $authorizer,
    ) {}

    /**
     * @throws AutoAssignmentRefused
     * @throws AssignmentRefused
     */
    public function assertCanRead(Actor $actor, ActorReference $target): void
    {
        if ($this->admission->admits($actor) || self::isSelf($actor, $target)) {
            return;
        }

        $this->requireDispatcherOfAnotherAgent($actor, $target, AutoAssignmentRefused::forRead($actor));
    }

    /**
     * @throws AutoAssignmentRefused
     * @throws AssignmentRefused
     */
    public function assertCanWrite(Actor $actor, ActorReference $target): void
    {
        if ($this->admission->admits($actor)) {
            return;
        }

        $this->requireDispatcherOfAnotherAgent($actor, $target, AutoAssignmentRefused::forWrite($actor));
    }

    public function canReadTotals(Actor $actor, ActorReference $target): bool
    {
        return $this->admission->admits($actor) || ! self::isSelf($actor, $target);
    }

    /**
     * @throws AutoAssignmentRefused
     * @throws AssignmentRefused
     */
    private function requireDispatcherOfAnotherAgent(
        Actor $actor,
        ActorReference $target,
        AutoAssignmentRefused $denial,
    ): void {
        if (! $target->isAgent()) {
            throw $denial;
        }

        if (self::isSelf($actor, $target)) {
            throw $denial;
        }

        $this->requireStoredAuthority($actor, $denial);
        $this->agents->requireDispatcher($actor->actorId());
    }

    /**
     * Refuses an actor that holds no stored authority another request could evaluate, such as the engine.
     *
     * @throws AutoAssignmentRefused
     */
    private function requireStoredAuthority(Actor $actor, AutoAssignmentRefused $denial): void
    {
        try {
            $target = ActorReference::of($actor);

            $this->authorizer->filterActions(
                $target,
                AssignmentPolicy::class,
                AssignmentRecord::class,
                [],
            );
        } catch (ActorNotAllowed|ActorUnavailable) {
            throw $denial;
        }
    }

    private static function isSelf(Actor $actor, ActorReference $target): bool
    {
        return ActorReference::of($actor)->isSameAs($target);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\TakeTask;

use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Assignments\Contracts\AssignmentProviderRegistry;
use App\Assignments\Contracts\AssignmentStorage;
use App\Bus\Attributes\Atomic;
use App\Bus\Results\AfterCommit;
use App\Inboxes\Models\Inbox;
use App\Projects\Exceptions\CrossProjectEdge;
use App\Records\Exceptions\RecordUnavailable;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\Assignment;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Events\TaskHeld;
use Domain\Tasks\Exceptions\TaskRunTaken;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Generator;

/**
 * Assigns the task to the acting actor, keeps it when they hold it already, takes it from an inbox they are a member
 * of, and says the task is held once that is saved.
 */
#[Atomic]
final readonly class TakeTaskHandler extends TaskCommandHandler
{
    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private AssignmentStorage $store,
        private AssignmentProviderRegistry $providers,

    ) {}

    /**
     * @return Generator<int, AfterCommit, mixed, void>
     *
     * @throws TaskRunTaken
     */
    public function handle(TakeTaskCommand $command): Generator
    {
        $task = $this->task->resolve();

        $actor = $command->actor();

        $record = $task->assignmentIdentity();

        $this->assertAgentCanJoin($actor, $record);

        $assignment = $this->taken($task, $record, $actor);

        yield new TaskHeld(
            $task->id,
            $command->runNumber,
            $actor,
            $assignment->reference->id,
        )->afterCommit();
    }

    /**
     * The assignment of the task to the actor: new when nobody holds it, kept when the actor does, taken over from an
     * inbox the actor is a member of.
     *
     * @throws TaskRunTaken
     */
    private function taken(Task $task, RecordIdentity $record, ActorReference $actor): Assignment
    {
        $holder = AssigneeIdentity::ofActorReference($actor);
        $current = $this->store->lockCurrent($record);

        if ($current->isEmpty()) {
            return $this->store->assignIfUnassigned($record, $holder);
        }

        $held = $current->get();

        if ($held->holder()->isSameAs($holder)) {
            return $held;
        }

        if (! self::isMemberOfHoldingInbox($held, $actor)) {
            throw TaskRunTaken::forTask($task);
        }

        return $this->store->replace($held, $holder);
    }

    private static function isMemberOfHoldingInbox(Assignment $held, ActorReference $actor): bool
    {
        $holder = $held->holder();

        if ($holder->type !== Inbox::ASSIGNEE_TYPE) {
            return false;
        }

        return InboxResolver::one($holder->id)->resolve()->hasActiveMember($actor);
    }

    /**
     * Refuses a retired agent, and an agent whose project may not take a task of the task's project.
     */
    private function assertAgentCanJoin(ActorReference $actor, RecordIdentity $record): void
    {
        if (! ActorAbility::WorksInSessions->isHeldBy($actor)) {
            return;
        }

        $agent = AgentResolver::one($actor->id)->locked()->resolve();
        $agent->assertNotRetired();
        $projectOwner = $agent->projectOwner();
        $recordOwners = $this->providers->recordProvider($record->type)->ownersOf([$record]);
        $recordOwner = $recordOwners[$record->id] ?? throw RecordUnavailable::for($record);

        if (! $projectOwner->canJoin($recordOwner)) {
            throw CrossProjectEdge::forRecord("{$record->type} {$record->id}");
        }
    }
}

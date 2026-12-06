<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Assignments\Contracts\AssignmentStorage;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Resolvers\Records\AssignmentRecordResolver;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\Assignment;
use App\Support\Data\RecordIdentity;
use App\Support\Lifecycle\AgentLockService;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Exceptions\TaskRunTaken;
use Domain\Tasks\Models\Task;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Who works on a task: the actor the task is assigned to. Taking a task assigns it to the actor, from nobody or from
 * an inbox the actor is a member of; a task another actor holds is not taken.
 */
final readonly class TaskHolderService
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AssignmentRecordResolver $record,

        #[Resolver]
        private InboxMemberResolver $member,

        // ----------[ Dependencies ]----------

        private AssignmentStorage $store,
        private AgentLockService $agents,
        private AssignmentRelease $release,

    ) {}

    /**
     * Assigns the task to the actor, or keeps it when the actor holds it already.
     *
     * @throws TaskRunTaken
     */
    public function take(Task $task, ActorReference $actor): Assignment
    {
        $record = $task->assignmentIdentity();

        $this->assertAgentCanJoin($actor, $record);

        $holder = AssigneeIdentity::ofActorReference($actor);
        $current = $this->store->lockCurrent($record);

        if ($current->isEmpty()) {
            return $this->store->assignIfUnassigned($record, $holder);
        }

        return $this->takeOver($current->get(), $holder, $task, $actor);
    }

    /**
     * The actor each task is assigned to, keyed by task id; a task nobody holds, or an inbox holds, is left out.
     *
     * @param  list<Task>  $tasks
     * @return array<string, ActorReference>
     */
    public function holdersOf(array $tasks): array
    {
        $taskIds = array_map(fn (Task $task) => $task->id, $tasks);
        $assignments = array_values($this->record->forRecords(Task::linkType(), $taskIds)->many()->resolve()->all());
        $holders = [];

        foreach ($assignments as $assignment) {
            $holders = [
                ...$holders,
                ...self::actorHolding($assignment->toAssignment),
            ];
        }

        return $holders;
    }

    /**
     * The actor the task is assigned to, when an actor holds it.
     *
     * @return Option<ActorReference>
     */
    public function holderOf(Task $task): Option
    {
        $holders = $this->holdersOf([$task]);

        if (! array_key_exists($task->id, $holders)) {
            return None::create();
        }

        return new Some($holders[$task->id]);
    }

    private function isMemberOfHoldingInbox(Assignment $held, ActorReference $actor): bool
    {
        if ($held->holder()->type !== Inbox::ASSIGNEE_TYPE) {
            return false;
        }

        return $this->member->activeFor($held->holder()->id, $actor)->optional()->resolve()->isDefined();
    }

    /**
     * The actor holding the assignment, keyed by its task's id; none when an inbox holds it.
     *
     * @return array<string, ActorReference>
     */
    private static function actorHolding(Assignment $assignment): array
    {
        $holder = $assignment->holder();

        if ($holder->type === Inbox::ASSIGNEE_TYPE) {
            return [];
        }

        return [$assignment->record->id => ActorReference::fromStored($holder->type, $holder->id)];
    }

    private function assertAgentCanJoin(ActorReference $actor, RecordIdentity $record): void
    {
        if (! ActorAbility::WorksInSessions->isHeldBy($actor)) {
            return;
        }

        $agent = $this->agents->lockShared($actor->id);
        $this->release->assertJoinable($agent->projectOwner(), $record);
    }

    private function takeOver(Assignment $held, AssigneeIdentity $holder, Task $task, ActorReference $actor): Assignment
    {
        if ($held->holder()->isSameAs($holder)) {
            return $held;
        }

        if (! $this->isMemberOfHoldingInbox($held, $actor)) {
            throw TaskRunTaken::forTask($task);
        }

        return $this->store->replace($held, $holder);
    }
}

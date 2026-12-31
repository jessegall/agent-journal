<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverRunEnded;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\ClosedWorkActorIds;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Events\InboxArchived;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Tasks\Commands\MeetTaskWaits\MeetTaskWaitsCommand;
use Domain\Tasks\Models\TaskWait;

/**
 * Opens the tasks that waited for an agent once it answered the one who waits, or its work is over.
 */
final readonly class OpenTasksWaitingForAgent
{
    public function __construct(
        private AgentsApi $agents,
        private ClosedWorkActorIds $closedWork,
        private CommandBus $commands,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Looks only at the agents a task waits for.
     */
    public function handle(
        DriverRunEnded|InboxArchived|InboxDeleted|InboxMemberRemoved|AgentDeleted|MessageCreated $event,
    ): void {
        if ($event instanceof MessageCreated) {
            $this->meetAnswered($event);

            return;
        }

        if ($event instanceof AgentDeleted) {
            $this->meet(TaskWait::awaitedSubjects('agent', [$event->actorId]), __('tasks.waits.deleted'));

            return;
        }

        $awaited = TaskWait::awaitedSubjects('agent', $this->actorsOf($event));

        if ($awaited === []) {
            return;
        }

        $closed = $this->agents->findMany(AgentFilters::forActors($awaited), $this->closedWork);

        $this->meet($closed, __('tasks.waits.agent_done'));
    }

    /**
     * Meets the waits on the writer of those its message answers; a message that asks for an answer answers nobody.
     */
    private function meetAnswered(MessageCreated $event): void
    {
        if ($event->isNarration || TaskWait::awaitedSubjects('agent', [$event->writerId]) === []) {
            return;
        }

        $isQuestion = $this->inboxes->findMessageById($event->messageId)
            ->filter(static fn (MessageContract $message): bool => $message->requestsAnswer)
            ->isDefined();

        $answered = $this->answeredBy($event);

        if (! $isQuestion && $answered !== []) {
            $this->meet([$event->writerId], __('tasks.waits.agent_answered'), new Some($answered));
        }
    }

    /**
     * The actors the message answers: the only other one in the chat, and the writer of the message it replies to.
     *
     * @param  MessageCreated  $event
     * @return list<string>
     */
    private function answeredBy(MessageCreated $event): array
    {
        $answered = count($event->readerActorIds) === 1 ? $event->readerActorIds : [];

        foreach ($event->repliesToMessageId as $messageId) {
            foreach ($this->inboxes->findMessageById($messageId) as $asked) {
                $answered[] = $asked->actorId;
            }
        }

        return array_values(array_unique(array_diff($answered, [$event->writerId])));
    }

    /**
     * Meets the waits on the agents; nothing for none.
     *
     * @param  list<string>  $actorIds
     * @param  string  $line
     * @param  Option<list<string>>  $waiterActorIds
     */
    private function meet(array $actorIds, string $line, Option $waiterActorIds = new None()): void
    {
        if ($actorIds !== []) {
            $this->commands->dispatch(new MeetTaskWaitsCommand('agent', $actorIds, $line, $waiterActorIds));
        }
    }

    /**
     * The actors the event is about.
     *
     * @param  DriverRunEnded|InboxArchived|InboxDeleted|InboxMemberRemoved  $event
     * @return list<string>
     */
    private function actorsOf(DriverRunEnded|InboxArchived|InboxDeleted|InboxMemberRemoved $event): array
    {
        if ($event instanceof DriverRunEnded) {
            return [$event->actorId];
        }

        return $this->agents->findMany(AgentFilters::givenWorkIn($event->inboxId))->pluck('actorId')->values()->all();
    }
}

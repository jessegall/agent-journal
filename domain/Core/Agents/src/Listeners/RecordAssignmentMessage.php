<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Actors\JournalActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\Commands\RecordWorkMessage\RecordWorkMessageCommand;
use Domain\Core\Agents\Dto\WorkWords;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;

/**
 * Keeps what an agent and its child agent of the journal write each other in the inbox of the work, after the brief.
 */
final readonly class RecordAssignmentMessage
{
    public function __construct(
        private CommandBus $commands,
        private InboxesApi $inboxes,
        private DriverRunStore $runs,
    ) {}

    /**
     * Records the message; nothing for the brief, a message of somebody else or one in any other inbox.
     */
    public function handle(MessageCreated $created): void
    {
        if (JournalActor::hasId($created->writerId)) {
            return;
        }

        foreach (AgentAssignment::query()->forInbox($created->inboxId)->option() as $work) {
            $isOfTheTwo = in_array($created->writerId, [$work->parent_actor_id, $work->child_actor_id], true);

            if ($created->messageId !== $work->message_id && $isOfTheTwo) {
                $this->record($work, $created);
            }
        }
    }

    /**
     * Records the message as a report when the child agent does not work any more.
     */
    private function record(AgentAssignment $work, MessageCreated $created): void
    {
        $filters = MessageFilters::inInbox($created->inboxId)->only([$created->messageId]);
        $runFilters = DriverRunFilters::byActors($work->child_actor_id)->forSubjects(InboxSubject::of($work->inbox_id));
        $isWorking = $this->runs->exists($runFilters->open());
        $message = $this->inboxes->findMessages($filters, new MessageHeaders())->sole();
        $words = WorkWords::inInbox($work, $message, $isWorking);

        $bulkId = $created->bulkId->filterNot(static fn (): bool => $words->isByAssignee);
        $record = new RecordWorkMessageCommand($work->child_id, $words, $work->subject, $bulkId);

        $this->commands->dispatch($record);
    }
}

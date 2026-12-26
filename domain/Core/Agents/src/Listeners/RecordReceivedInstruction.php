<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Commands\ReceiveInstruction\ReceiveInstructionCommand;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;

/**
 * Keeps which message of its parent a child agent received last, so its answer is to what it saw, and not to what was
 * written or changed since.
 */
final readonly class RecordReceivedInstruction
{
    public function __construct(private CommandBus $commands, private InboxesApi $inboxes) {}

    /**
     * Records the message the child agent was given in the inbox of its work, when its parent wrote it.
     */
    public function handle(MessageRead $read): void
    {
        $given = AgentAssignment::query()->forInbox($read->inboxId)->forChildActor($read->readerId);

        foreach ($given->option() as $work) {
            $filters = MessageFilters::inInbox($read->inboxId)->only($read->messageId);
            $headers = $this->inboxes->findMessages($filters, new MessageHeaders());

            if ($headers->contains(static fn (MessageHeader $message): bool => $work->isGivenBy($message->actorId))) {
                $this->commands->dispatch(new ReceiveInstructionCommand($work->id, $read->messageId));
            }
        }
    }
}

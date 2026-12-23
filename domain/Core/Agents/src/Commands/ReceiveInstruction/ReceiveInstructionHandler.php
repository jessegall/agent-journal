<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ReceiveInstruction;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;

#[Handles(ReceiveInstructionCommand::class)]
final readonly class ReceiveInstructionHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes, private CurrentActor $current) {}

    /**
     * Keeps the message as the newest instruction the subagent has; nothing for one deleted since.
     */
    public function handle(ReceiveInstructionCommand $command, AgentAssignment $assignment): AgentAssignment
    {
        $filters = MessageFilters::inInbox($assignment->inbox_id)->only($command->messageId);

        // Looking it up opens it for nobody.
        $found = $this->current->withoutActor(fn (): mixed => $this->inboxes->findMessages($filters)->first());

        foreach (Option::fromValue($found) as $message) {
            $assignment->receive($message);
        }

        return $assignment;
    }
}

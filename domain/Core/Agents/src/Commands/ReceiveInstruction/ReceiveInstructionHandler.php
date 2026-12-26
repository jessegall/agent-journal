<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ReceiveInstruction;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;

#[Handles(ReceiveInstructionCommand::class)]
final readonly class ReceiveInstructionHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Keeps the message as the newest instruction the child agent has; nothing for one deleted since.
     */
    public function handle(ReceiveInstructionCommand $command, AgentAssignment $assignment): AgentAssignment
    {
        $filters = MessageFilters::inInbox($assignment->inbox_id)->only($command->messageId);

        $found = $this->inboxes->findMessages($filters)->first();

        foreach (Option::fromValue($found) as $message) {
            $assignment->receive($message);
        }

        return $assignment;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordSubagentMessage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\SubagentMessage;

#[Handles(RecordSubagentMessageCommand::class)]
final readonly class RecordSubagentMessageHandler extends CommandHandler
{
    /**
     * Keeps the message with the subagent.
     */
    public function handle(RecordSubagentMessageCommand $command, Agent $agent): SubagentMessage
    {
        return SubagentMessage::create($agent, $command->words, $command->subject);
    }
}

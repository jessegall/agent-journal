<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordSubagentMessage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Enums\SubagentMessageType;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\SubagentMessage;
use Domain\Core\Agents\Support\SubagentProgressReader;

#[Handles(RecordSubagentMessageCommand::class)]
final readonly class RecordSubagentMessageHandler extends CommandHandler
{
    public function __construct(private SubagentProgressReader $progress) {}

    /**
     * Keeps the message with the subagent, a report with how many files the subagent changed.
     */
    public function handle(RecordSubagentMessageCommand $command, Agent $agent): SubagentMessage
    {
        $isReport = $command->words->type->is(SubagentMessageType::Report);
        $changedFiles = $isReport ? $this->countChangedFiles($agent) : 0;

        return SubagentMessage::create($agent, $command->words, $command->subject, $changedFiles);
    }

    /**
     * How many files the subagent changed so far.
     */
    private function countChangedFiles(Agent $agent): int
    {
        $changes = $this->progress->activityOf($agent->asResource())->fileChanges;

        return count(array_unique(array_column($changes, 'path')));
    }
}

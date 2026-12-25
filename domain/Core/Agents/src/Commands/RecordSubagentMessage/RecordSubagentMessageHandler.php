<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordSubagentMessage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Enums\SubagentMessageType;
use Domain\Core\Agents\Jobs\CloseFinishedSubagentWork;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\SubagentMessage;
use Domain\Core\Agents\Support\SubagentProgressReader;
use Generator;

#[Handles(RecordSubagentMessageCommand::class)]
final readonly class RecordSubagentMessageHandler extends CommandHandler
{
    public function __construct(private SubagentProgressReader $progress) {}

    /**
     * Keeps the message with the subagent, a report with how many files the subagent changed. One that is kept already
     * changes nothing. A dismissed subagent that gets a message is back in the lists; one it writes itself as its last turn
     * ends leaves it dismissed.
     *
     * @param  RecordSubagentMessageCommand  $command
     * @param  Agent  $agent
     * @return Generator<int, CloseFinishedSubagentWork, mixed, SubagentMessage>
     */
    public function handle(RecordSubagentMessageCommand $command, Agent $agent): Generator
    {
        foreach ($command->words->messageId as $messageId) {
            foreach (SubagentMessage::query()->forMessage($messageId)->option() as $kept) {
                return $kept;
            }
        }

        $isReport = $command->words->type->is(SubagentMessageType::Report);

        if ($isReport) {
            $changedFiles = $this->countChangedFiles($agent);
        } else {
            $changedFiles = 0;
        }

        if ($command->words->isMessageToSubagent()) {
            $agent->comeBack();
        }

        $message = SubagentMessage::create($agent, $command->words, $command->subject, $changedFiles);

        if ($agent->findParent()->isDefined()) {
            yield new CloseFinishedSubagentWork($agent->id);
        }

        return $message;
    }

    /**
     * How many files the subagent changed so far.
     */
    private function countChangedFiles(Agent $agent): int
    {
        $changes = $this->progress->fileChangesOf($agent->asResource());

        return count(array_unique(array_column($changes, 'path')));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordWorkMessage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Enums\WorkMessageType;
use Domain\Core\Agents\Jobs\CloseReportedWork;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\WorkMessage;
use Domain\Core\Agents\Support\WorkProgressReader;
use Generator;

#[Handles(RecordWorkMessageCommand::class)]
final readonly class RecordWorkMessageHandler extends CommandHandler
{
    public function __construct(private WorkProgressReader $progress) {}

    /**
     * Keeps the message with the child agent once, a report with how many files the child agent changed. A dismissed
     * child agent that gets a message is back in the lists; one it writes itself as its last turn ends leaves it
     * dismissed.
     *
     * @param  RecordWorkMessageCommand  $command
     * @param  Agent  $agent
     * @return Generator<int, CloseReportedWork, mixed, WorkMessage>
     */
    public function handle(RecordWorkMessageCommand $command, Agent $agent): Generator
    {
        foreach ($command->words->messageId as $messageId) {
            foreach (WorkMessage::query()->forMessage($messageId)->option() as $kept) {
                return $kept;
            }
        }

        $isReport = $command->words->type->is(WorkMessageType::Report);

        if ($isReport) {
            $changedFiles = $this->countChangedFiles($agent);
        } else {
            $changedFiles = 0;
        }

        if ($command->words->isMessageToAssignee()) {
            $agent->comeBack();
        }

        $message = WorkMessage::create(
            $agent,
            $command->words,
            $command->subject,
            $changedFiles,
            $command->bulkId,
        );

        // The job, what the parent asks later, and words written while the work goes on never end it.
        $mayBeEnd = $command->words->type->isOneOf(WorkMessageType::Report, WorkMessageType::End);

        if ($mayBeEnd) {
            yield new CloseReportedWork($agent->id);
        }

        return $message;
    }

    /**
     * How many files the child agent changed so far.
     */
    private function countChangedFiles(Agent $agent): int
    {
        $changes = $this->progress->fileChangesOf($agent->asResource());

        return count(array_unique(array_column($changes, 'path')));
    }
}

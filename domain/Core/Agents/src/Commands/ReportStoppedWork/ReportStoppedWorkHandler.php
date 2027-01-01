<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ReportStoppedWork;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Core\Agents\Data\StoppedReportData;
use Domain\Core\Agents\Messages\AssignmentAnswer;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Support\HeldBackMessages;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Dto\MessageCopy;

#[Handles(ReportStoppedWorkCommand::class)]
final readonly class ReportStoppedWorkHandler extends CommandHandler
{
    /**
     * The first message of a run under this key is its report; the same one again changes nothing.
     */
    private const string REPORT_KEY = 'report-%s';

    public function __construct(
        private AssignmentAnswer $answers,
        private InboxesApi $inboxes,
        private CurrentActor $current,
    ) {}

    /**
     * Writes the report as the answer to what the child agent received last, unless it answered that itself.
     */
    public function handle(ReportStoppedWorkCommand $command, AgentAssignment $assignment): AgentAssignment
    {
        if ($assignment->isAnsweredWithRecord() || $this->isReported($command, $assignment)) {
            return $assignment;
        }

        $assignment->noteStopReport(new StoppedReportData($command->runId));

        $instructionId = $this->answers->instructionIdOf($assignment);
        $key = sprintf(self::REPORT_KEY, $command->runId);
        $copy = MessageCopy::keyed($key, 1);

        $send = $this->inboxes->send(
            $assignment->inbox_id,
            $command->report,
            new Some($instructionId),
            copy: new Some($copy),
            ...);

        HeldBackMessages::unlessHeldBack($this->current->actingAs($assignment->child_actor_id, $send, ...));

        return $assignment;
    }

    /**
     * Whether the work that stopped between turns was already answered.
     */
    private function isReported(ReportStoppedWorkCommand $command, AgentAssignment $assignment): bool
    {
        return ! $command->isInTurn && $this->answers->isAnswered($assignment);
    }
}

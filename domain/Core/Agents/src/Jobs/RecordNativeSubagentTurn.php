<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Sessions\Contracts\NativeSubagentReader;
use App\Engine\Sessions\Dto\NativeSubagentReport;
use Domain\Core\Agents\Commands\RecordSubagentMessage\RecordSubagentMessageCommand;
use Domain\Core\Agents\Dto\SubagentWords;
use Domain\Core\Agents\Enums\NativeStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\NativeOccurrence;

/**
 * Keeps the job of a native child as it starts, and its report each time it stops; one that was broken off has none.
 */
final readonly class RecordNativeSubagentTurn implements Job
{
    public function __construct(public string $agentId, public NativeStatus $status, public string $subject) {}

    /**
     * The job or report from a native occurrence that just started or ended.
     */
    public static function forOccurrence(Agent $child, NativeOccurrence $occurrence): self
    {
        return new self($child->id, $occurrence->status, $occurrence->getDriverRun()->subject);
    }

    /**
     * Records what the change says; a child that goes on after it stopped has its job already.
     */
    public function handle(CommandBus $commands, NativeSubagentReader $reports): void
    {
        $child = Agent::query()->findOrFail($this->agentId);
        $key = $child->native_key->get();
        $report = $reports->reportsOf([$key])[$key];
        $words = $this->wordsOf($report);

        $commands->dispatch(new RecordSubagentMessageCommand($child->id, $words, $this->subject));
    }

    /**
     * What the child was given as it started, or wrote as it stopped.
     */
    private function wordsOf(NativeSubagentReport $report): SubagentWords
    {
        if ($this->status->is(NativeStatus::Running)) {
            return SubagentWords::job($report->title, $report->work);
        }

        return SubagentWords::ending($report->result->filter(
            fn (): bool => $this->status->is(NativeStatus::Finished),
        ));
    }
}

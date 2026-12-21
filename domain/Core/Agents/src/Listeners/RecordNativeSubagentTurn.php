<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Contracts\NativeSubagentReader;
use App\Engine\Sessions\Dto\NativeSubagentReport;
use Domain\Core\Agents\Commands\RecordSubagentMessage\RecordSubagentMessageCommand;
use Domain\Core\Agents\Dto\SubagentWords;
use Domain\Core\Agents\Enums\NativeStatus;
use Domain\Core\Agents\Events\NativeOccurrenceChanged;
use Domain\Core\Agents\Models\Agent;

/**
 * Keeps the job of a native child as it starts, and its report each time it stops; one that was broken off has none.
 */
final readonly class RecordNativeSubagentTurn
{
    public function __construct(private CommandBus $commands, private NativeSubagentReader $reports) {}

    /**
     * Records what the change says; a child that goes on after it stopped has its job already.
     */
    public function handle(NativeOccurrenceChanged $change): void
    {
        $child = Agent::query()->findOrFail($change->agentId);

        if ($change->isRunning() && ! $change->isFirst) {
            return;
        }

        $key = $child->native_key->get();
        $words = self::wordsOf($change, $this->reports->reportsOf([$key])[$key]);

        $this->commands->dispatch(new RecordSubagentMessageCommand($child->id, $words, $change->subject));
    }

    /**
     * What the child was given as it started, or wrote as it stopped.
     */
    private static function wordsOf(NativeOccurrenceChanged $change, NativeSubagentReport $report): SubagentWords
    {
        if ($change->isRunning()) {
            return SubagentWords::job($report->title, $report->work);
        }

        return SubagentWords::ending($report->result->filter(
            static fn (): bool => $change->status->is(NativeStatus::Finished),
        ));
    }
}

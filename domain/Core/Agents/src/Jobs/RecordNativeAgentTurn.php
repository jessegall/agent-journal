<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Subagents\Contracts\NativeSubagentReader;
use Domain\Core\Agents\Commands\RecordWorkMessage\RecordWorkMessageCommand;
use Domain\Core\Agents\Dto\WorkWords;
use Domain\Core\Agents\Enums\NativeStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\NativeOccurrence;

/**
 * Keeps the job of a native child as it starts, and its report each time it stops; one that was broken off has none.
 */
final readonly class RecordNativeAgentTurn implements Job
{
    public function __construct(
        public string $agentId,
        public string $key,
        public NativeStatus $status,
        public string $subject,
    ) {}

    /**
     * The job or report from a native occurrence that just started or ended.
     */
    public static function forOccurrence(Agent $child, NativeOccurrence $occurrence): self
    {
        $run = $occurrence->getDriverRun();

        return new self($child->id, $child->native_key->get(), $occurrence->status, $run->subject);
    }

    /**
     * Records what the change says; a child that goes on after it stopped has its job already.
     */
    public function handle(CommandBus $commands, NativeSubagentReader $reports): void
    {
        $words = $this->wordsFrom($reports);

        $commands->dispatch(new RecordWorkMessageCommand($this->agentId, $words, $this->subject));
    }

    /**
     * What the child was given as it started, or wrote as it stopped.
     */
    private function wordsFrom(NativeSubagentReader $reports): WorkWords
    {
        if ($this->status->is(NativeStatus::Running)) {
            $report = $reports->jobOf($this->key);

            return WorkWords::job($report->title, $report->work);
        }

        $result = $this->resultWhenFinished($reports);

        return WorkWords::ending($result);
    }

    /**
     * The result of the agent, once it finished.
     *
     * @param  NativeSubagentReader  $reports
     * @return Option<string>
     */
    private function resultWhenFinished(NativeSubagentReader $reports): Option
    {
        if (! $this->status->is(NativeStatus::Finished)) {
            return new None();
        }

        return $reports->resultOf($this->key);
    }
}

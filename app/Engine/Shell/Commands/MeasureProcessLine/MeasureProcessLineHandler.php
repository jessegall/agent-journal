<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\MeasureProcessLine;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Data\QueuedAgentData;
use App\Engine\Shell\Data\RunningProcessData;
use App\Engine\Shell\Events\ProcessLineMeasured;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessActivityReader;
use Generator;

#[Handles(MeasureProcessLineCommand::class)]
final readonly class MeasureProcessLineHandler extends CommandHandler
{
    /**
     * How many of the processes that hold a place are named, the oldest first.
     */
    private const int RUNNING_LIMIT = 10;

    public function __construct(private ProcessActivityReader $activities) {}

    /**
     * Raises the line as it stands, once two agents or more wait in it.
     *
     * @return Generator<mixed, ProcessLineMeasured>
     */
    public function handle(): Generator
    {
        $waiting = $this->waitingAgents();

        if (count($waiting) < 2) {
            return;
        }

        $running = Process::query()->usingQueueSlot()->withMachineRuns()
            ->oldest('id')
            ->limit(self::RUNNING_LIMIT)
            ->get();

        yield new ProcessLineMeasured($waiting, $running->map($this->runningOf(...))->values()->all());
    }

    /**
     * Each agent that waits, once, since its oldest process still in line; a native child is an agent of its own.
     *
     * @return list<QueuedAgentData>
     */
    private function waitingAgents(): array
    {
        return Process::query()->inLineWithRuns()->get()
            ->unique(static fn (Process $process): string => $process->waitingAgentKey())
            ->map(static fn (Process $process): QueuedAgentData => QueuedAgentData::from([
                'actorId' => $process->actor_id,
                'nativeSubagentKey' => $process->native_subagent_key,
                'subject' => $process->run->subject,
                'minutesWaiting' => $process->minutesQueued(),
            ]))
            ->values()
            ->all();
    }

    /**
     * What the process that holds a place does now.
     */
    private function runningOf(Process $process): RunningProcessData
    {
        return RunningProcessData::from([
            'processId' => $process->id,
            'number' => $process->number,
            'actorId' => $process->actor_id,
            'name' => $process->shownName(),
            'activity' => $this->activities->activityOf($process),
            'lastLine' => $this->activities->lastLineOf($process),
        ]);
    }
}
